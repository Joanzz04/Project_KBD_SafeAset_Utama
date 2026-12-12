<?php

namespace App\Http\Controllers\Agent;

use App\Enums\DocumentStatus;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionDocument;
use App\Services\DocumentVerificationService;
use App\Services\EscrowReleaseService;
use Illuminate\Http\Request;
use RuntimeException;

class VerificationController extends Controller
{
    public function __construct(
        private DocumentVerificationService $svc,
        private EscrowReleaseService $escrowSvc
    ) {}

    public function show(Transaction $transaction)
    {
        abort_unless(
            (int) $transaction->agent_id === (int) auth()->id(),
            403
        );

        $transaction->load([
            'property',
            'buyer',
            'seller',
            'documents',
            'escrowAccount',
        ]);

        return view('agent.transactions.show', compact('transaction'));
    }

    public function updateDoc(Request $req, TransactionDocument $doc)
    {
        $data = $req->validate([
            'status' => ['required', 'in:VERIFIED,REJECTED'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->svc->verifyDocument(
                $doc,
                $req->user(),
                DocumentStatus::from($data['status']),
                $data['notes'] ?? null
            );

            return back()->with('success', 'Status dokumen berhasil diperbarui.');

        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function finalize(Transaction $transaction)
    {
        try {
            $this->svc->finalizeVerification(
                $transaction,
                auth()->user()
            );

            return back()->with(
                'success',
                'Verifikasi selesai. Transaksi siap untuk pencairan escrow.'
            );

        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function release(Transaction $transaction)
    {
        try {
            $this->escrowSvc->release(
                $transaction,
                auth()->user()
            );

            return back()->with(
                'success',
                'Dana escrow berhasil dicairkan. Transaksi telah COMPLETED.'
            );

        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
