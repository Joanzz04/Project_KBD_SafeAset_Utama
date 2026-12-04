<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserIdentity extends Model
{
    protected $table = 'user_identities';

    // Tabel ini hanya punya created_at
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'nik_encrypted',
        'nik_blind_index',
        'ktp_file_id',
    ];

    protected $hidden = ['nik_blind_index'];

    protected function casts(): array
    {
        return [
            // NIK terenkripsi otomatis (NFR-S06), didekripsi saat dibaca
            'nik_encrypted' => 'encrypted',
        ];
    }

    /**
     * Blind index (HMAC-SHA256) untuk mengecek NIK unik tanpa menyimpan NIK polos.
     * Catatan: memakai APP_KEY, jadi mengganti APP_KEY akan mengubah hasil indeks.
     */
    public static function blindIndex(string $nik): string
    {
        return hash_hmac('sha256', $nik, (string) config('app.key'));
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ktpFile()
    {
        return $this->belongsTo(UploadedFile::class, 'ktp_file_id');
    }
}
