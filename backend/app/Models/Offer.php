<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    public const STATUS_SUBMITTED = 'SUBMITTED';
    public const STATUS_ACCEPTED  = 'ACCEPTED';
    public const STATUS_REJECTED  = 'REJECTED';
    public const STATUS_WITHDRAWN = 'WITHDRAWN';

    protected $table = 'offers';

    protected $fillable = [
        'property_id',
        'buyer_id',
        'offer_price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'offer_price' => 'decimal:2',
            'created_at'  => 'datetime',
            'updated_at'  => 'datetime',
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

    public function isSubmitted(): bool
    {
        return $this->status === self::STATUS_SUBMITTED;
    }
}
