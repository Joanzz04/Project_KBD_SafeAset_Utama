<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\EscrowAccount;
use App\Models\EscrowLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    /** Daftar transaksi milik pengguna (Buyer, Seller, Agent, Admin). */
    public function index(Request $request)
    {
        $user = $request->user();
        
        $transactions = Transaction::with(['property', 'buyer', 'seller', 'agent', 'escrowAccount'])
            ->where(function ($q) use ($user) {
                if ($user->isAdmin()) {
                    // Admin bisa lihat semua transaksi
                } elseif ($user->isAgent()) {
                    $q->where('agent_id', $user->id);
                } else {
                    $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id);
                }
            })
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('transactions.index', compact('transactions'));
    }

    /** 
     * Buyer membayar ke Escrow (Simulasi / Langsung).
     * Tetap dipertahankan jika ada yang ingin bypass.
     */
    public function pay(Request $request, Transaction $transaction)
    {
        $user = $request->user();

        abort_unless((int) $transaction->buyer_id === (int) $user->id, 403, 'Anda bukan pembeli di transaksi ini.');
        abort_unless($transaction->status === Transaction::STATUS_AWAITING_ESCROW, 400, 'Status transaksi tidak valid untuk pembayaran.');

        DB::transaction(function () use ($transaction) {
            $transaction->update(['status' => Transaction::STATUS_ESCROW_FUNDED]);

            $escrow = EscrowAccount::firstOrCreate(
                ['transaction_id' => $transaction->id],
                [
                    'virtual_account_number' => 'VA-' . strtoupper(uniqid()),
                    'status' => 'FUNDED',
                ]
            );

            EscrowLedger::create([
                'escrow_account_id' => $escrow->id,
                'amount' => $transaction->agreed_price,
                'entry_type' => 'IN',
                'reference_key' => 'PAY-' . $transaction->id,
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Pembayaran simulasi berhasil! Dana telah ditahan di Escrow.');
    }

    /** 
     * Agent Konfirmasi Dana Masuk (Setelah Buyer kirim bukti via WA).
     */
    public function confirmFunds(Request $request, Transaction $transaction)
    {
        $user = $request->user();
        
        // DEFENSE: Hanya Agent terkait yang bisa konfirmasi
        abort_unless($user->isAgent() && (int) $transaction->agent_id === (int) $user->id, 403, 'Hanya Agent terkait yang dapat konfirmasi.');
        
        // DEFENSE: Status harus menunggu escrow
        abort_unless($transaction->status === Transaction::STATUS_AWAITING_ESCROW, 400, 'Status transaksi tidak valid.');

        DB::transaction(function () use ($transaction) {
            $transaction->update(['status' => Transaction::STATUS_ESCROW_FUNDED]);
            
            $escrow = EscrowAccount::firstOrCreate(
                ['transaction_id' => $transaction->id],
                ['virtual_account_number' => 'VA-' . strtoupper(uniqid()), 'status' => 'FUNDED']
            );

            EscrowLedger::create([
                'escrow_account_id' => $escrow->id,
                'amount' => $transaction->agreed_price,
                'entry_type' => 'IN',
                'reference_key' => 'PAY-' . $transaction->id,
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Dana dikonfirmasi masuk. Menunggu verifikasi dokumen.');
    }

    /** 
     * Admin melepas dana.
     */
    public function release(Request $request, Transaction $transaction)
    {
        $user = $request->user();

        abort_unless($user->isAdmin(), 403, 'Hanya Admin yang dapat melepas dana.');

        if (in_array($user->id, [$transaction->buyer_id, $transaction->seller_id, $transaction->agent_id])) {
            return back()->with('error', 'Anda tidak boleh melepas dana untuk transaksi yang Anda ikuti.');
        }

        abort_unless($transaction->status === Transaction::STATUS_IN_VERIFICATION, 400, 'Dokumen belum diverifikasi oleh Agent.');

        DB::transaction(function () use ($transaction) {
            $escrow = $transaction->escrowAccount;
            $price = (float) $transaction->agreed_price;

            $sellerAmount   = $price * 0.95;
            $agentAmount    = $price * 0.03;
            $platformAmount = $price * 0.02;

            EscrowLedger::insert([
                ['escrow_account_id' => $escrow->id, 'amount' => $sellerAmount,   'entry_type' => 'OUT_SELLER',   'reference_key' => 'REL-SELL-' . $transaction->id, 'created_at' => now()],
                ['escrow_account_id' => $escrow->id, 'amount' => $agentAmount,    'entry_type' => 'OUT_AGENT',    'reference_key' => 'REL-AGT-'  . $transaction->id, 'created_at' => now()],
                ['escrow_account_id' => $escrow->id, 'amount' => $platformAmount, 'entry_type' => 'OUT_PLATFORM', 'reference_key' => 'REL-PLT-'  . $transaction->id, 'created_at' => now()],
            ]);

            $transaction->update(['status' => Transaction::STATUS_COMPLETED]);
            $escrow->update(['status' => 'RELEASED']);
            $transaction->property->update(['status' => 'SOLD']);
        });

        return back()->with('success', 'Dana berhasil dilepas. Transaksi Selesai.');
    }
}