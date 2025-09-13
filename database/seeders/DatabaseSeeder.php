<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            UserSeeder::class,
            SpecialiteSeeder::class,
            PatientSeeder::class,
            MedecinSeeder::class,
        ]);
    }
}
