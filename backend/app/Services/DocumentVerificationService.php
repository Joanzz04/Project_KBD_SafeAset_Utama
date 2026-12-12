<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\TransactionDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DocumentVerificationService
{
    public function verifyDocument(
        TransactionDocument $doc,
        User $agent,
        DocumentStatus $status,
        ?string $notes = null
    ): void {
        if (!$agent->isAgent()) {
            abort(403);
        }

        if (!in_array($status, [
            DocumentStatus::VERIFIED,
            DocumentStatus::REJECTED,
        ], true)) {
            throw new RuntimeException('Status verifikasi tidak valid.');
        }

        DB::transaction(function () use ($doc, $agent, $status, $notes) {

            $lockedDoc = TransactionDocument::query()
                ->whereKey($doc->id)
                ->lockForUpdate()
                ->firstOrFail();

            $transaction = Transaction::query()
                ->whereKey($lockedDoc->transaction_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $transaction->agent_id !== (int) $agent->id) {
                abort(403, 'Anda bukan Agent transaksi ini.');
            }

            if ($transaction->status !== TransactionStatus::ESCROW_FUNDED) {
                throw new RuntimeException(
                    'Dokumen hanya dapat diverifikasi saat escrow FUNDED.'
                );
            }

            $lockedDoc->update([
                'status' => $status,
                'verified_by' => $agent->id,
                'verified_at' => now(),
                'notes' => $notes,
            ]);
        });
    }

    public function finalizeVerification(
        Transaction $transaction,
        User $agent
    ): void {
        DB::transaction(function () use ($transaction, $agent) {

            $t = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$agent->isAgent() || (int) $t->agent_id !== (int) $agent->id) {
                abort(403, 'Anda bukan Agent transaksi ini.');
            }

            if ($t->status !== TransactionStatus::ESCROW_FUNDED) {
                throw new RuntimeException(
                    'Transaksi harus berstatus ESCROW_FUNDED.'
                );
            }

            $verifiedTypes = $t->documents()
                ->where('status', DocumentStatus::VERIFIED->value)
                ->get()
                ->map(fn (TransactionDocument $doc) => $doc->type->value)
                ->all();

            $requiredTypes = array_map(
                fn (DocumentType $type) => $type->value,
                DocumentType::required()
            );

            $missing = array_diff($requiredTypes, $verifiedTypes);

            if (!empty($missing)) {
                throw new RuntimeException(
                    'Dokumen wajib belum lengkap atau belum diverifikasi.'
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

            $t->update([
                'status' => TransactionStatus::IN_VERIFICATION,
                'verified_by' => $agent->id,
                'verified_at' => now(),
            ]);
        });
    }
}
