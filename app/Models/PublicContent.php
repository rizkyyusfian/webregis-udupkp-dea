<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PublicContent extends Model
{
    use HasFactory;

    public const TYPES = ['announcement', 'service_summary', 'contact', 'address', 'legal_basis', 'download'];

    protected $fillable = [
        'key', 'title', 'body', 'url', 'file_path', 'file_name', 'mime_type', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }
}
