<?php

namespace App\Http\Controllers\Seller;

use App\Enums\DocumentType;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class SellerDocumentController extends Controller
{
    /**
     * Menampilkan halaman upload dokumen Seller.
     */
    public function show(Transaction $transaction)
    {
        abort_unless(
            (int) $transaction->seller_id === (int) auth()->id(),
            403
        );

        $transaction->load([
            'documents',
            'property',
            'agent',
        ]);

        $availableTypes = DocumentType::uploadableBySeller();

        return view(
            'seller.transactions.show',
            compact('transaction', 'availableTypes')
        );
    }

    /**
     * Seller mengunggah dokumen properti.
     */
    public function store(Request $request, Transaction $transaction)
    {
        abort_unless(
            (int) $transaction->seller_id === (int) auth()->id(),
            403
        );

        $validated = $request->validate([
            'type' => [
                'required',
                Rule::in(
                    array_map(
                        fn ($type) => $type->value,
                        DocumentType::uploadableBySeller()
                    )
                ),
            ],
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],
        ]);

        $filePath = null;

        try {
            DB::transaction(function () use (
                $transaction,
                $validated,
                $request,
                &$filePath
            ) {
                // Kunci transaksi selama proses upload.
                $lockedTransaction = Transaction::query()
                    ->whereKey($transaction->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Periksa ulang pemilik transaksi.
                abort_unless(
                    (int) $lockedTransaction->seller_id === (int) auth()->id(),
                    403
                );

                // Upload hanya setelah dana masuk escrow.
                if (
                    $lockedTransaction->status
                    !== TransactionStatus::ESCROW_FUNDED
                ) {
                    abort(
                        403,
                        'Dokumen hanya bisa diunggah setelah dana masuk escrow.'
                    );
                }

                // Simpan file di private storage.
                $filePath = $request->file('file')->store(
                    "escrow/{$lockedTransaction->id}",
                    'private'
                );

                if (!$filePath) {
                    throw new \RuntimeException(
                        'File gagal disimpan.'
                    );
                }

                TransactionDocument::create([
                    'transaction_id' => $lockedTransaction->id,
                    'type'           => $validated['type'],
                    'file_path'      => $filePath,
                    'uploaded_by'    => auth()->id(),
                    'status'         => 'PENDING',
                ]);
            });

            return back()->with(
                'success',
                'Dokumen berhasil diunggah dan menunggu verifikasi Agent.'
            );

        } catch (Throwable $e) {
            // Hapus file jika penyimpanan database gagal.
            if ($filePath) {
                Storage::disk('private')->delete($filePath);
            }

            throw $e;
        }
    }
}
