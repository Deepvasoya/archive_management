<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Exercise;

class ExerciseSeeder extends Seeder
{
    public function run()
    {
        Exercise::create(['year' => 2023, 'description' => 'Example exercice for 2023']);
        Exercise::create(['year' => 2024, 'description' => 'Example exercice for 2024']);
    }
}

