<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    protected $table = 'bank_accounts';

    // Tabel ini hanya punya created_at
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'account_number_encrypted',
        'masked_number',
        'bank_name',
        'account_holder_name',
    ];

    protected $hidden = ['account_number_encrypted'];

    protected function casts(): array
    {
        return [
            'account_number_encrypted' => 'encrypted',
            'account_holder_name'      => 'encrypted',
            'bank_name'                => 'encrypted',
            'masked_number'            => 'encrypted',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
