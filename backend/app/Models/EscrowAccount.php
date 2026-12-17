<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EscrowAccount extends Model
{
    protected $table = 'escrow_accounts';

    protected $fillable = [
        'transaction_id',
        'virtual_account_number',
        'status',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function ledgers()
    {
        return $this->hasMany(EscrowLedger::class, 'escrow_account_id');
    }
}