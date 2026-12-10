<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EscrowLedger extends Model
{
    protected $table = 'escrow_ledger';

    public $timestamps = false; // Karena di DB hanya ada created_at

    protected $fillable = [
        'escrow_account_id',
        'amount',
        'entry_type',
        'reference_key',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }
}