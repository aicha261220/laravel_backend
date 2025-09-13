<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Specialite;

class SpecialiteSeeder extends Seeder
{
    public function run()
    {
        $specialites = [
            [
                'nom' => 'Médecine Générale',
                'description' => 'Prise en charge globale des patients, prévention et soins de première ligne',
                'prix_consultation' => 25000,
                'icone' => 'fa-user-md'
            ],
            [
                'nom' => 'Cardiologie',
                'description' => 'Spécialité médicale qui étudie le cœur et les vaisseaux sanguins',
                'prix_consultation' => 45000,
                'icone' => 'fa-heartbeat'
            ],
            [
                'nom' => 'Dermatologie',
                'description' => 'Spécialité médicale qui traite les maladies de la peau',
                'prix_consultation' => 35000,
                'icone' => 'fa-hand-paper'
            ],
            [
                'nom' => 'Pédiatrie',
                'description' => 'Spécialité médicale consacrée aux enfants et adolescents',
                'prix_consultation' => 30000,
                'icone' => 'fa-child'
            ],
            [
                'nom' => 'Gynécologie',
                'description' => 'Spécialité médicale qui étudie la physiologie de la femme',
                'prix_consultation' => 40000,
                'icone' => 'fa-venus'
            ],
            [
                'nom' => 'Ophtalmologie',
                'description' => 'Spécialité médicale qui traite les troubles et maladies de l\'œil',
                'prix_consultation' => 35000,
                'icone' => 'fa-eye'
            ],
            [
                'nom' => 'ORL',
                'description' => 'Oto-Rhino-Laryngologie, spécialité chirurgicale de la tête et du cou',
                'prix_consultation' => 38000,
                'icone' => 'fa-deaf'
            ],
            [
                'nom' => 'Neurologie',
                'description' => 'Spécialité médicale qui étudie les troubles du système nerveux',
                'prix_consultation' => 50000,
                'icone' => 'fa-brain'
            ],
            [
                'nom' => 'Psychiatrie',
                'description' => 'Spécialité médicale dédiée aux maladies mentales',
                'prix_consultation' => 45000,
                'icone' => 'fa-head-side-virus'
            ],
            [
                'nom' => 'Dentaire',
                'description' => 'Soins dentaires et chirurgie buccale',
                'prix_consultation' => 20000,
                'icone' => 'fa-tooth'
            ]
        ];

        foreach ($specialites as $specialite) {
            Specialite::create($specialite);
        }
    }
}
