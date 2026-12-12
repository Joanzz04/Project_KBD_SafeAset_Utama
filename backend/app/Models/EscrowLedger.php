<?php

namespace App\Models;

use App\Enums\LedgerRecipientRole;
use Illuminate\Database\Eloquent\Model;

class EscrowLedger extends Model
{
    protected $table = 'escrow_ledger';

    public $timestamps = false;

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
            'amount'     => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    // ⬇️ TAMBAHAN
    public static function makeReferenceKey(int $transactionId, LedgerRecipientRole $role): string
    {
        return "ESC-{$transactionId}-{$role->value}";
    }

    public static function alreadyReleased(int $transactionId): bool
    {
        return self::where('reference_key', 'like', "ESC-{$transactionId}-%")->exists();
    }
}