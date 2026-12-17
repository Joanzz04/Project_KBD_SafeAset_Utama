<?php

namespace App\Support;

/**
 * Versi Syarat & Ketentuan Penjual.
 *
 * Setiap kali isi di frontend/views/partials/seller-terms.blade.php berubah,
 * naikkan VERSION dan perbarui UPDATED_AT. Versi yang disetujui pemohon dicatat
 * di audit log (SELLER_APPLICATION_SUBMITTED) sebagai bukti persetujuan.
 */
final class SellerTerms
{
    public const VERSION = '1.1';

    public const UPDATED_AT = '10 Desember 2026';
}
