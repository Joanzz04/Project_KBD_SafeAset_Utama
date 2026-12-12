<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Model;

class TransactionDocument extends Model
{
    protected $fillable = [
        'transaction_id', 'type', 'file_path', 'uploaded_by',
        'status', 'verified_by', 'verified_at', 'notes',
    ];

    protected $casts = [
        'type'        => DocumentType::class,
        'status'      => DocumentStatus::class,
        'verified_at' => 'datetime',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}