<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UploadedFile extends Model
{
    protected $table = 'uploaded_files';

    public $timestamps = false;

    protected $fillable = [
        'file_name',
        'mime_type',
        'file_size',
        'file_path',
    ];

    protected function casts(): array
    {
        return [
            'file_size'  => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function property()
    {
        return $this->hasOne(Property::class, 'certificate_file_id');
    }
}
