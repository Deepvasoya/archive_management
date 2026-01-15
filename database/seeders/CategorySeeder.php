<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Market', 'description' => 'Market-related documents'],
            ['name' => 'HR', 'description' => 'Human Resources documents'],
            ['name' => 'Contracts', 'description' => 'Legal contracts and agreements'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
