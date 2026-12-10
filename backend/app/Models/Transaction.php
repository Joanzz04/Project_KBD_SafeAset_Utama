<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    public const STATUS_AWAITING_ESCROW = 'AWAITING_ESCROW';
    public const STATUS_ESCROW_FUNDED   = 'ESCROW_FUNDED';
    public const STATUS_IN_VERIFICATION = 'IN_VERIFICATION';
    public const STATUS_COMPLETED       = 'COMPLETED';
    public const STATUS_CANCELLED       = 'CANCELLED';
    public const STATUS_DISPUTED        = 'DISPUTED';

    protected $table = 'transactions';

    protected $fillable = [
        'property_id',
        'buyer_id',
        'seller_id',
        'agent_id',
        'agreed_price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'agreed_price' => 'decimal:2',
            'created_at'   => 'datetime',
            'updated_at'   => 'datetime',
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

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    // --- TAMBAHAN: Relasi ke Escrow ---
    public function escrowAccount()
    {
        return $this->hasOne(EscrowAccount::class, 'transaction_id');
    }
}