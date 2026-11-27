<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'transaction_logs';

    // Tabel ini tidak memiliki kolom updated_at
    const UPDATED_AT = null;

    protected $fillable = [
        'transaction_id',
        'actor_id',
        'actor_role',
        'action_name',
        'old_value',
        'new_value',
        'ip_address',
        'created_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
