<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use Illuminate\Http\Request;

class EscrowController extends Controller
{
    /**
     * Admin hanya dapat melihat riwayat transaksi COMPLETED.
     */
    public function index(Request $request)
    {
        $transactions = Transaction::query()
            ->with([
                'property',
                'buyer',
                'seller',
                'agent',
            ])
            ->where(
                'status',
                TransactionStatus::COMPLETED->value
            )
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = $request->q;

                $query->where(function ($q) use ($keyword) {
                    if (is_numeric($keyword)) {
                        $q->where('id', $keyword);
                    }

                    $q->orWhereHas('property', function ($property) use ($keyword) {
                        $property->where('title', 'like', "%{$keyword}%");
                    });
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.escrow.index', compact('transactions'));
    }
}
