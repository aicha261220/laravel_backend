<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Patient;
use Carbon\Carbon;

class PatientSeeder extends Seeder
{
    public function run()
    {
        // IMPORTANT: Créer d'abord le profil patient pour l'utilisateur existant
        $patientUser = User::where('email', 'patient@test.com')->first();
        if ($patientUser && !$patientUser->patient) {
            Patient::create([
                'user_id' => $patientUser->id,
                'date_naissance' => Carbon::parse('1990-05-15'),
                'sexe' => 'F',
                'profession' => 'Enseignante',
                'mutuelle' => 'IPRES'
            ]);
        }

        // Patients supplémentaires
        $patients = [
            [
                'user' => [
                    'nom' => 'Ndiaye',
                    'prenom' => 'Fatou',
                    'email' => 'fatou.ndiaye@email.com',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 123 11 11',
                    'adresse' => 'Sacré-Cœur, Dakar',
                    'role' => 'patient',
                    'email_verified_at' => now()
                ],
                'patient' => [
                    'date_naissance' => Carbon::parse('1990-05-15'),
                    'sexe' => 'F',
                    'profession' => 'Enseignante',
                    'mutuelle' => 'IPRES'
                ]
            ],
            [
                'user' => [
                    'nom' => 'Fall',
                    'prenom' => 'Ibrahima',
                    'email' => 'ibrahima.fall@email.com',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 123 22 22',
                    'adresse' => 'Liberté 6, Dakar',
                    'role' => 'patient',
                    'email_verified_at' => now()
                ],
                'patient' => [
                    'date_naissance' => Carbon::parse('1985-12-08'),
                    'sexe' => 'M',
                    'profession' => 'Ingénieur',
                    'mutuelle' => 'CSS'
                ]
            ],
            [
                'user' => [
                    'nom' => 'Sarr',
                    'prenom' => 'Awa',
                    'email' => 'awa.sarr@email.com',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 123 33 33',
                    'adresse' => 'Almadies, Dakar',
                    'role' => 'patient',
                    'email_verified_at' => now()
                ],
                'patient' => [
                    'date_naissance' => Carbon::parse('1995-03-22'),
                    'sexe' => 'F',
                    'profession' => 'Comptable',
                    'allergies' => 'Pénicilline',
                    'mutuelle' => 'IPRESS'
                ]
            ]
        ];

        foreach ($patients as $data) {
            $user = User::create($data['user']);
            Patient::create(array_merge($data['patient'], ['user_id' => $user->id]));
        }
    }
}
