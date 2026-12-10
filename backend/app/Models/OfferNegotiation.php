<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfferNegotiation extends Model
{
    protected $table = 'offer_negotiations';

    protected $fillable = [
        'offer_id',
        'actor_id',
        'actor_role',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}