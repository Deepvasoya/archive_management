<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Exercise extends Model
{
    use HasFactory;

    protected $table = 'exercises';

    protected $fillable = ['year', 'active', 'description'];

    /**
     * Relationship with folders.
     */
    public function folders()
    {
        return $this->hasMany(Folder::class,'exercice_id');
    }
}
