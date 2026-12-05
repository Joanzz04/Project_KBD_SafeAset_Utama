<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class AuditLog extends Model
{
    protected $table = 'transaction_logs';

    // Tabel ini tidak memiliki kolom updated_at
    const UPDATED_AT = null;

    protected $fillable = [
        'transaction_id',
        'actor_id',
        'actor_role',
        'action_name',
        'old_value',
        'new_value',
        'ip_address',
        'created_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Nilai lama dalam bahasa manusia, bukan JSON mentah.
     */
    public function getOldValueHumanAttribute(): string
    {
        return $this->humanize($this->old_value);
    }

    /**
     * Nilai baru dalam bahasa manusia, bukan JSON mentah.
     */
    public function getNewValueHumanAttribute(): string
    {
        return $this->humanize($this->new_value);
    }

    private function humanize(?string $json): string
    {
        if ($json === null || trim($json) === '') {
            return '—';
        }

        $data = json_decode($json, true);

        if (! is_array($data)) {
            return $json;
        }

        $lines = [];

        foreach ($data as $key => $value) {
            $lines[] = $this->label((string) $key) . ': ' . $this->value((string) $key, $value);
        }

        return $lines === [] ? '—' : implode("\n", $lines);
    }

    private function label(string $key): string
    {
        $labels = [
            'status'               => 'Status',
            'username'             => 'Nama pengguna',
            'email'                => 'Email',
            'role'                 => 'Peran',
            'actor_role'           => 'Peran pelaku',
            'failed_login_attempts' => 'Percobaan login gagal',
            'lockout_until'        => 'Terkunci sampai',
            'reason'               => 'Alasan',
            'request_id'           => 'ID permintaan',
            'identifier_hash'      => 'Sidik masukan',
            'user_id'              => 'ID pengguna',
            'applicant_id'         => 'ID pemohon',
            'application_id'       => 'ID pengajuan',
            'property_id'          => 'ID properti',
            'seller_id'            => 'ID penjual',
            'transaction_id'       => 'ID transaksi',
            'title'                => 'Judul properti',
            'price'                => 'Harga',
            'city'                 => 'Kota',
            'district'             => 'Kecamatan',
            'full_address'         => 'Alamat lengkap',
            'certificate_number'   => 'Nomor sertifikat',
            'name_matched'         => 'Kecocokan nama KTP',
            'note'                 => 'Catatan',
            'review_note'          => 'Catatan review',
            'rejection_reason'     => 'Alasan penolakan',
            'bank_name'            => 'Bank',
            'account_holder_name'  => 'Nama pemilik rekening',
            'deactivate_listings'  => 'Nonaktifkan listing',
            'must_change_password' => 'Wajib ganti kata sandi',
            'sessions_revoked'     => 'Sesi diputus',
            'role_status'          => 'Status peran',
            'target_user_id'       => 'ID pengguna sasaran',
            'target_username'      => 'Nama pengguna sasaran',
        ];

        return $labels[$key] ?? ucwords(str_replace('_', ' ', $key));
    }

    private function value(string $key, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $text = (string) $value;

        if (in_array($key, ['status', 'role', 'actor_role'], true)) {
            return $this->translateStatus($text);
        }

        if ($key === 'name_matched') {
            return match (strtolower($text)) {
                'accepted', 'match', 'matched' => 'Cocok',
                'rejected', 'mismatch'         => 'Tidak cocok',
                default                        => $text,
            };
        }

        if ($key === 'reason') {
            return match ($text) {
                'permanent_reset' => 'Reset permanen oleh admin',
                default           => $text,
            };
        }

        if (in_array($key, ['price', 'amount', 'total'], true) && is_numeric($text)) {
            return 'Rp ' . number_format((float) $text, 0, ',', '.');
        }

        if (in_array($key, ['lockout_until', 'created_at', 'updated_at'], true)) {
            try {
                return Carbon::parse($text)->locale('id')->translatedFormat('d F Y H:i') . ' WIB';
            } catch (\Throwable) {
                return $text;
            }
        }

        return $text;
    }

    private function translateStatus(string $value): string
    {
        return match (strtoupper($value)) {
            'ACTIVE'        => 'Aktif',
            'PENDING_EMAIL' => 'Menunggu persetujuan admin',
            'PENDING_APPROVAL' => 'Menunggu persetujuan admin',
            'SUSPENDED'     => 'Ditangguhkan',
            'PENDING'       => 'Menunggu review',
            'APPROVED'      => 'Disetujui',
            'REJECTED'      => 'Ditolak',
            'REVOKED'       => 'Dicabut',
            'PENDING_REVIEW' => 'Menunggu verifikasi',
            'AVAILABLE'     => 'Tersedia',
            'RESERVED'      => 'Direservasi',
            'SOLD'          => 'Terjual',
            'REMOVED'       => 'Dihapus',
            'ADMIN'         => 'Admin',
            'AGENT'         => 'Agen',
            'SELLER'        => 'Penjual',
            'BUYER'         => 'Pembeli',
            'GUEST'         => 'Tamu',
            'USER'          => 'Pengguna',
            default         => $value,
        };
    }
}
