<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UploadedFile extends Model
{
    protected $table = 'uploaded_files';

    // Tabel ini hanya punya created_at
    const UPDATED_AT = null;

    protected $fillable = [
        'file_name',
        'mime_type',
        'file_size',
        'file_path',
    ];
}
