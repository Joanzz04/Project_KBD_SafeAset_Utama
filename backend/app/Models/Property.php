<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    protected $table = 'properties';

    public $timestamps = true;

    protected $fillable = [
        'seller_id',
        'title',
        'price',
        'city',
        'district',
        'full_address_encrypted',
        'description',
        'certificate_number_blind_index',
        'certificate_file_id',
        'agent_id',
        'status',
    ];

    // Relasi ke Penjual (User)
    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    // Relasi ke Agent yang memvalidasi
    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }
}
