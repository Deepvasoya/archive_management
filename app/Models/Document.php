<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;

    protected $primaryKey = 'document_id';

    protected $fillable = [
        'folder_id',
        'case_number',
        'box_number',
        'subject',
        'location',
        'description',
        'active',
        'lost',
        'keywords',
    ];

    protected $casts = [
        'keywords' => 'array',
    ];

    /**
     * Relationship with the folder.
     */
    public function folder()
    {
        return $this->belongsTo(Folder::class, 'folder_id', 'folder_id');
    }

    public function versions()
    {
        return $this->hasMany(Version::class, 'document_id', 'document_id');
    }

    public function getFileUrlsAttribute()
    {
        if (is_array($this->files)) {
            return array_map(fn($file) => asset('storage/' . $file), $this->files);
        }
        return [];
    }
}
