<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyPhoto extends Model
{
    protected $table = 'property_photos';

    public $timestamps = true;

    protected $fillable = [
        'property_id',
        'file_id',
    ];

    protected function casts(): array
    {
        return [
            'property_id' => 'integer',
            'file_id'     => 'integer',
        ];
    }

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function file()
    {
        return $this->belongsTo(UploadedFile::class, 'file_id');
    }
}
