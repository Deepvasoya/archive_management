<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingSeeder extends Seeder
{
    public function run()
    {
        if (!Setting::first()) {
            Setting::create([
                'company_name' => 'STRATUSWEB',
                'manager'      => 'Youssef',
                'logo'         => 'logo.png',
                'address'      => 'N°189 Lot Ikhtiar Hay Firdaous, Marrakesh 40080',
                'phone_number' => '+212 123 456 789',
                'email'        => 'contact@entreprise.com',
                'website'      => 'https://www.stratusweb.info/',
                'language'     => 'fr'
            ]);
        }
    }
}
