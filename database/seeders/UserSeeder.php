<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run()
    {
        // Créer un administrateur
        User::create([
            'nom' => 'Admin',
            'prenom' => 'System',
            'email' => 'admin@medical.com',
            'password' => Hash::make('password123'),
            'telephone' => '+221 77 123 45 67',
            'adresse' => 'Dakar, Sénégal',
            'role' => 'admin',
            'email_verified_at' => now()
        ]);

        // Créer quelques utilisateurs de test
        User::create([
            'nom' => 'Diatta',
            'prenom' => 'Aminata',
            'email' => 'patient@test.com',
            'password' => Hash::make('password123'),
            'telephone' => '+221 77 234 56 78',
            'adresse' => 'Plateau, Dakar',
            'role' => 'patient',
            'email_verified_at' => now()
        ]);

        User::create([
            'nom' => 'Sow',
            'prenom' => 'Dr. Moussa',
            'email' => 'medecin@test.com',
            'password' => Hash::make('password123'),
            'telephone' => '+221 77 345 67 89',
            'adresse' => 'Mermoz, Dakar',
            'role' => 'medecin',
            'email_verified_at' => now()
        ]);
    }
}
