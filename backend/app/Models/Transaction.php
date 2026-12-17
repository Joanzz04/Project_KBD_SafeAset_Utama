<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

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
        'public_id',
        'property_id',
        'buyer_id',
        'seller_id',
        'agent_id',
        'agreed_price',
        'status',
        // ⬇️ tambahan baru
        'verified_by',
        'verified_at',
        'released_by',
        'released_at',
        'completed_at',
    ];

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction): void {
            if (empty($transaction->public_id)) {
                $transaction->public_id = 'TXN-' . Str::random(12);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'agreed_price'  => 'decimal:2',
            'status'        => TransactionStatus::class, // ⬅️ AKTIFKAN ENUM
            'created_at'    => 'datetime',
            'updated_at'    => 'datetime',
            'verified_at'   => 'datetime',
            'released_at'   => 'datetime',
            'completed_at'  => 'datetime',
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

    public function escrowAccount()
    {
        return $this->hasOne(EscrowAccount::class, 'transaction_id');
    }

    // ⬇️ RELASI BARU
    public function documents()
    {
        return $this->hasMany(TransactionDocument::class);
    }

    public function ledger()
    {
        return $this->hasManyThrough(
            EscrowLedger::class,
            EscrowAccount::class,
            'transaction_id',
            'escrow_account_id',
            'id',
            'id'
        );
    }
}