<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;

class Folder extends Model
{
    use HasFactory;

    protected $primaryKey = 'folder_id';

    protected $fillable = [
        'exercice_id',
        'category_id',
        'color',
        'cabinet',
        'classification_type',
        'description',
    ];

    public function up(): void
    {
        Schema::create('folders', function (Blueprint $table) {
            $table->id('folder_id');
            $table->foreignId('exercise_id')->constrained()->onDelete('cascade');
            $table->foreignId('category_id')->constrained('categories')->onDelete('cascade');
            $table->string('color');
            $table->string('cabinet');
            $table->enum('classification_type', ['Chronological', 'Alphabetical', 'Numeric']);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Relationship with the exercise.
     */
    public function exercice()
    {
        return $this->belongsTo(Exercise::class,'exercice_id', 'id');
    }

    /**
     * Relationship with documents.
     */
    public function documents()
    {
        return $this->hasMany(Document::class,'folder_id', 'folder_id');
    }

    /**
     * Relationship with categories.
     */

    public function category()
    {
        return $this->belongsTo(Category::class,'category_id', 'id');
    }

}
