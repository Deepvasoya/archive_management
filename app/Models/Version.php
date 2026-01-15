<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Version extends Model
{
    use HasFactory;

    protected $primaryKey = 'version_id';

    protected $fillable = [
        'document_id',
        'version_number',
        'files',
        'version_comment',
    ];

    protected $casts = [
        'files' => 'array',
    ];

    /**
     * Relationship with the document.
     */
    public function document()
    {
        return $this->belongsTo(Document::class, 'document_id', 'document_id');
    }

    /**
     * Get URLs for all files in this version.
     */
    public function getFileUrlsAttribute()
    {
        return array_map(fn($file) => asset('storage/' . $file), $this->files);
    }
}

