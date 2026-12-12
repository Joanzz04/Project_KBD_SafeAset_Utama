<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\TransactionStatus;
use App\Models\TransactionDocument;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    /**
     * Mengunduh dokumen transaksi sesuai hak akses pengguna.
     */
    public function download(TransactionDocument $doc)
    {
        $user = auth()->user();

        abort_unless($user, 403);

        $tx = $doc->transaction;

        abort_unless($tx, 404);

        $isSeller = (int) $user->id === (int) $tx->seller_id;
        $isAgent = (int) $user->id === (int) $tx->agent_id;
        $isBuyer = (int) $user->id === (int) $tx->buyer_id;

        // Seller hanya boleh mengakses dokumen transaksinya sendiri.
        if ($isSeller) {
            // Diizinkan.
        }

        // Agent hanya boleh mengakses transaksi yang ditugaskan kepadanya.
        elseif ($isAgent) {
            // Diizinkan.
        }

        // Buyer hanya boleh mengakses dokumen properti yang sudah diverifikasi.
        elseif ($isBuyer) {

            abort_unless(
                $tx->status === TransactionStatus::COMPLETED,
                403,
                'Dokumen hanya tersedia setelah transaksi selesai.'
            );

            abort_unless(
                in_array($doc->type, [
                    DocumentType::SERTIFIKAT,
                    DocumentType::LAINNYA,
                ], true),
                403,
                'Dokumen identitas pribadi tidak dapat diakses Buyer.'
            );

            abort_unless(
                $doc->status === DocumentStatus::VERIFIED,
                403,
                'Dokumen belum diverifikasi Agent.'
            );
        }

        // Admin tidak memiliki akses unduh dokumen.
        else {
            abort(403, 'Anda tidak memiliki izin mengunduh dokumen ini.');
        }

        // Pastikan file tersimpan di private storage.
        abort_unless(
            $doc->file_path
            && Storage::disk('private')->exists($doc->file_path),
            404,
            'File dokumen tidak ditemukan.'
        );

        return Storage::disk('private')->download(
            $doc->file_path
        );
    }
}
