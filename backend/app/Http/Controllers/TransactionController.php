<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    /** Daftar transaksi milik pengguna (sebagai pembeli atau penjual). */
    public function index(Request $request)
    {
        $user = $request->user();

        abort_unless($user->hasRole('BUYER') || $user->isSeller(), 403, 'Halaman ini hanya untuk Pembeli dan Penjual.');

        $transactions = Transaction::with(['property', 'buyer', 'seller', 'agent'])
            ->where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('transactions.index', compact('transactions'));
    }
}
