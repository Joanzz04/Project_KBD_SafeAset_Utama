<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\LedgerRecipientRole;
use App\Enums\TransactionStatus;
use App\Models\EscrowAccount;
use App\Models\EscrowLedger;
use App\Models\Property;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EscrowReleaseService
{
    public function release(Transaction $transaction, User $agent): void
    {
        if (!$agent->isAgent()) {
            abort(403, 'Hanya Agent yang dapat mencairkan escrow.');
        }

        DB::transaction(function () use ($transaction, $agent): void {

            $t = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $t->agent_id !== (int) $agent->id) {
                abort(403, 'Anda bukan Agent untuk transaksi ini.');
            }

            if ($t->status !== TransactionStatus::IN_VERIFICATION) {
                throw new RuntimeException(
                    'Transaksi harus berstatus IN_VERIFICATION.'
                );
            }

            if (EscrowLedger::alreadyReleased((int) $t->id)) {
                throw new RuntimeException(
                    'Pencairan sudah tercatat. Pencairan ganda dibatalkan.'
                );
            }

            // Pastikan semua dokumen wajib sudah VERIFIED.
            $verifiedTypes = $t->documents()
                ->where('status', DocumentStatus::VERIFIED->value)
                ->get()
                ->map(fn ($doc) => $doc->type->value)
                ->all();

            $requiredTypes = array_map(
                fn (DocumentType $type) => $type->value,
                DocumentType::required()
            );

            $missing = array_diff($requiredTypes, $verifiedTypes);

            if (!empty($missing)) {
                throw new RuntimeException(
                    'Masih ada dokumen wajib yang belum diverifikasi.'
                );
            }

            $unfinished = $t->documents()
                ->whereIn('status', [
                    DocumentStatus::PENDING->value,
                    DocumentStatus::REJECTED->value,
                ])
                ->exists();

            if ($unfinished) {
                throw new RuntimeException(
                    'Masih ada dokumen PENDING atau REJECTED.'
                );
            }

            // Kunci akun escrow agar tidak diproses bersamaan.
            $escrow = EscrowAccount::query()
                ->where('transaction_id', $t->id)
                ->lockForUpdate()
                ->first();

            if (!$escrow) {
                throw new RuntimeException('Akun escrow tidak ditemukan.');
            }

            if ($escrow->status !== 'FUNDED') {
                throw new RuntimeException(
                    'Status escrow harus FUNDED sebelum pencairan.'
                );
            }

            if (!$t->seller_id || !$t->agent_id) {
                throw new RuntimeException(
                    'Data Seller atau Agent belum lengkap.'
                );
            }

            // Pastikan dana yang masuk benar-benar sesuai harga transaksi.
            $incoming = DB::table('escrow_ledger')
                ->where('escrow_account_id', $escrow->id)
                ->where('entry_type', 'IN')
                ->sum('amount');

            $totalCents = $this->toCents((string) $t->agreed_price);
            $incomingCents = $this->toCents((string) $incoming);

            if ($totalCents <= 0) {
                throw new RuntimeException('Nilai transaksi tidak valid.');
            }

            if ($incomingCents !== $totalCents) {
                throw new RuntimeException(
                    'Dana masuk escrow tidak sama dengan nilai transaksi.'
                );
            }

            // Pembagian dalam satuan sen untuk menghindari kesalahan float.
            $sellerCents = $this->percentage($totalCents, 95);
            $agentCents = $this->percentage($totalCents, 3);

            // Platform menerima sisa pembulatan agar total selalu tepat.
            $platformCents = $totalCents - $sellerCents - $agentCents;

            if ($platformCents < 0) {
                throw new RuntimeException('Perhitungan alokasi tidak valid.');
            }

            $allocations = [
                [
                    'user_id' => $t->seller_id,
                    'cents' => $sellerCents,
                    'role' => LedgerRecipientRole::SELLER,
                ],
                [
                    'user_id' => $t->agent_id,
                    'cents' => $agentCents,
                    'role' => LedgerRecipientRole::AGENT,
                ],
                [
                    'user_id' => null,
                    'cents' => $platformCents,
                    'role' => LedgerRecipientRole::PLATFORM,
                ],
            ];

            if (
                array_sum(array_column($allocations, 'cents'))
                !== $totalCents
            ) {
                throw new RuntimeException(
                    'Total alokasi tidak sama dengan dana escrow.'
                );
            }

            foreach ($allocations as $allocation) {
                $amount = $this->fromCents($allocation['cents']);
                $role = $allocation['role'];

                EscrowLedger::create([
                    'escrow_account_id' => $escrow->id,
                    'amount' => $amount,
                    'entry_type' => $role->entryType(),
                    'reference_key' => EscrowLedger::makeReferenceKey(
                        (int) $t->id,
                        $role
                    ),
                    'created_at' => now(),
                ]);

                // Platform dicatat di ledger.
                // Saldo platform belum ditambahkan karena belum ada
                // akun platform dalam tabel users.
                if ($allocation['user_id'] !== null) {
                    $updated = User::query()
                        ->whereKey($allocation['user_id'])
                        ->increment('balance', $amount);

                    if (!$updated) {
                        throw new RuntimeException(
                            'Akun penerima dana tidak ditemukan.'
                        );
                    }
                }
            }

            $property = Property::query()
                ->whereKey($t->property_id)
                ->lockForUpdate()
                ->first();

            if (!$property) {
                throw new RuntimeException(
                    'Properti transaksi tidak ditemukan.'
                );
            }

            $escrow->update([
                'status' => 'RELEASED',
            ]);

            $t->update([
                'status' => TransactionStatus::COMPLETED,
                'released_by' => $agent->id,
                'released_at' => now(),
                'completed_at' => now(),
            ]);

            $property->update([
                'status' => 'SOLD',
            ]);
        });
    }

    private function percentage(int $cents, int $percentage): int
    {
        $whole = intdiv($cents, 100);
        $remainder = $cents % 100;

        return ($whole * $percentage)
            + intdiv(($remainder * $percentage) + 50, 100);
    }

    private function toCents(string $amount): int
    {
        $amount = trim($amount);

        if (!preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $amount, $matches)) {
            throw new RuntimeException('Format nominal uang tidak valid.');
        }

        $whole = (int) $matches[1];
        $fraction = str_pad($matches[2] ?? '', 2, '0');

        return ($whole * 100) + (int) $fraction;
    }

    private function fromCents(int $cents): string
    {
        return intdiv($cents, 100)
            . '.'
            . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
