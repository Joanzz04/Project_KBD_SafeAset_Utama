<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\EscrowAccount;
use App\Models\EscrowLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class TransactionController extends Controller
{
    /**
     * Daftar transaksi pengguna.
     * Admin hanya melihat transaksi COMPLETED.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $transactions = Transaction::query()
            ->with([
                'property',
                'buyer',
                'seller',
                'agent',
                'escrowAccount',
                'documents',
            ])
            ->when($user->isAdmin(), function ($query) {
                $query->where(
                    'status',
                    TransactionStatus::COMPLETED->value
                );
            })
            ->when(
                !$user->isAdmin() && $user->isAgent(),
                function ($query) use ($user) {
                    $query->where('agent_id', $user->id);
                }
            )
            ->when(
                !$user->isAdmin() && !$user->isAgent(),
                function ($query) use ($user) {
                    $query->where(function ($q) use ($user) {
                        $q->where('buyer_id', $user->id)
                            ->orWhere('seller_id', $user->id);
                    });
                }
            )
            ->orderByDesc('created_at')
            ->paginate(10);

        if ($user->isAdmin()) {
            return view('admin.escrow.index', compact('transactions'));
        }

        if ($user->isAgent()) {
            return view('agent.transactions', compact('transactions'));
        }

        return view('transactions.index', compact('transactions'));
    }

    /**
     * Buyer melakukan pembayaran manual.
     * Dana belum dicatat sebagai masuk sebelum Agent mengonfirmasi.
     */
    public function pay(Request $request, Transaction $transaction)
    {
        abort_unless(
            (int) $transaction->buyer_id === (int) $request->user()->id,
            403,
            'Anda bukan pembeli pada transaksi ini.'
        );

        abort_unless(
            $transaction->status === TransactionStatus::AWAITING_ESCROW,
            403,
            'Transaksi tidak sedang menunggu pembayaran.'
        );

        return back()->with(
            'info',
            'Silakan lakukan pembayaran sesuai instruksi. ' .
            'Dana akan dikonfirmasi oleh Agent setelah pembayaran diperiksa.'
        );
    }

    /**
     * Agent yang ditugaskan mengonfirmasi dana masuk ke escrow.
     */
    public function confirmFunds(
        Request $request,
        Transaction $transaction
    ) {
        $user = $request->user();

        abort_unless(
            $user->isAgent()
            && (int) $transaction->agent_id === (int) $user->id,
            403,
            'Hanya Agent yang ditugaskan pada transaksi ini yang dapat mengonfirmasi dana.'
        );

        try {
            DB::transaction(function () use ($transaction, $user) {
                $t = Transaction::query()
                    ->whereKey($transaction->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    (int) $t->agent_id === (int) $user->id,
                    403,
                    'Anda bukan Agent transaksi ini.'
                );

                if ($t->status !== TransactionStatus::AWAITING_ESCROW) {
                    throw new RuntimeException(
                        'Transaksi tidak sedang menunggu pembayaran escrow.'
                    );
                }

                if (!$t->agreed_price || (float) $t->agreed_price <= 0) {
                    throw new RuntimeException(
                        'Nilai transaksi tidak valid.'
                    );
                }

                $escrow = EscrowAccount::query()
                    ->where('transaction_id', $t->id)
                    ->lockForUpdate()
                    ->first();

                if (!$escrow) {
                    $escrow = EscrowAccount::create([
                        'transaction_id' => $t->id,
                        'virtual_account_number' =>
                            'VA-' . Str::upper(Str::random(20)),
                        'status' => 'AWAITING_FUNDS',
                    ]);
                }

                if ($escrow->status !== 'AWAITING_FUNDS') {
                    throw new RuntimeException(
                        'Status akun escrow tidak valid untuk konfirmasi pembayaran.'
                    );
                }

                $existingPayment = EscrowLedger::query()
                    ->where('escrow_account_id', $escrow->id)
                    ->where('entry_type', 'IN')
                    ->exists();

                if ($existingPayment) {
                    throw new RuntimeException(
                        'Dana masuk untuk transaksi ini sudah pernah dicatat.'
                    );
                }

                EscrowLedger::create([
                    'escrow_account_id' => $escrow->id,
                    'amount' => $t->agreed_price,
                    'entry_type' => 'IN',
                    'reference_key' => 'PAY-' . $t->id,
                    'created_at' => now(),
                ]);

                $escrow->update([
                    'status' => 'FUNDED',
                ]);

                $t->update([
                    'status' => TransactionStatus::ESCROW_FUNDED,
                ]);
            });

            return back()->with(
                'success',
                'Dana berhasil dikonfirmasi dan dicatat ke escrow. ' .
                'Transaksi menunggu verifikasi dokumen.'
            );

        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
