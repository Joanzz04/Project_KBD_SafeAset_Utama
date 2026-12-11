<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Property extends Model
{
    protected $table = 'properties';

    protected $fillable = [
        'public_id', // <-- TAMBAHAN UNTUK ANTI-IDOR
        'seller_id',
        'title',
        'price',
        'city',
        'district',
        'full_address_encrypted',
        'description',
        'certificate_number_blind_index',
        'certificate_file_id',
        'agent_id',
        'status',
    ];

    protected $hidden = [
        'certificate_number_blind_index',
    ];

    protected static function booted(): void
    {
        static::creating(function ($property) {
            if (empty($property->public_id)) {
                $property->public_id = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'full_address_encrypted' => 'encrypted',
            'price'                  => 'decimal:2',
            'created_at'             => 'datetime',
            'updated_at'             => 'datetime',
        ];
    }

    // --- TAMBAHAN UNTUK ANTI-IDOR ---
    // Memaksa Laravel menggunakan public_id di URL, bukan ID angka
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
    // --------------------------------

    // Relasi ke Penjual (User)
    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function certificate()
    {
        return $this->belongsTo(UploadedFile::class, 'certificate_file_id');
    }

    // Relasi ke Agent yang memvalidasi
    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    // Relasi ke foto properti (1 properti : N foto)
    public function photos()
    {
        return $this->hasMany(PropertyPhoto::class, 'property_id');
    }

    public function scopeAvailable($query)
    {
        return $query->where('status', 'AVAILABLE');
    }

    public function getFullAddressAttribute(): ?string
    {
        return $this->full_address_encrypted;
    }
}