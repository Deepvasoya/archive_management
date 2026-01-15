<?php

namespace Database\Seeders;

use App\Models\Folder;
use App\Models\Category;
use App\Models\Exercise;
use Illuminate\Database\Seeder;

class FolderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Fetch some exercises and categories to associate with folders
        $exercises = Exercise::all();
        $categories = Category::all();

        // Seed folders
        foreach ($exercises as $exercise) {
            foreach ($categories as $category) {
                Folder::create([
                    'exercice_id' => $exercise->id,
                    'category_id' => $category->id,
                    'color' => ['Blue', 'Yellow', 'Red', 'Green'][array_rand(['Blue', 'Yellow', 'Red', 'Green'])],
                    'cabinet' => 'Cabinet ' . chr(rand(65, 70)), // Cabinet A-F
                    'classification_type' => ['Chronological', 'Alphabetical', 'Numeric'][array_rand(['Chronological', 'Alphabetical', 'Numeric'])],
                    'description' => 'Folder for ' . $category->name . ' under ' . $exercise->year,
                ]);
            }
        }
    }
}
