<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    public const STATUS_SUBMITTED = 'SUBMITTED';
    public const STATUS_COUNTERED = 'COUNTERED';
    public const STATUS_ACCEPTED = 'ACCEPTED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_WITHDRAWN = 'WITHDRAWN';
    public const STATUS_EXPIRED = 'EXPIRED';

    public const VALIDITY_HOURS = 72;

    protected $table = 'offers';

    protected $fillable = [
        'property_id',
        'buyer_id',
        'offer_price',
        'counter_price',
        'status',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'offer_price' => 'decimal:2',
            'counter_price' => 'decimal:2',
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    // --- TAMBAHAN: Relasi ke Riwayat Negosiasi ---
    public function negotiations()
    {
        return $this->hasMany(OfferNegotiation::class)->orderBy('created_at', 'asc');
    }

    public function isSubmitted(): bool
    {
        return $this->status === self::STATUS_SUBMITTED;
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_SUBMITTED, self::STATUS_COUNTERED], true)
            && $this->expires_at?->isFuture();
    }

    public function getDisplayStatusAttribute(): string
    {
        return in_array($this->status, [self::STATUS_SUBMITTED, self::STATUS_COUNTERED], true)
            && ($this->expires_at === null || ! $this->expires_at->isFuture())
                ? self::STATUS_EXPIRED
                : $this->status;
    }
}