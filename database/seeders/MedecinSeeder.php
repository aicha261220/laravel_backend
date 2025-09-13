<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Medecin;
use App\Models\Specialite;

class MedecinSeeder extends Seeder
{
    public function run()
    {
        $specialites = Specialite::all();

        $medecins = [
            [
                'user' => [
                    'nom' => 'Diop',
                    'prenom' => 'Dr. Mamadou',
                    'email' => 'dr.diop@clinic.com',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 234 11 11',
                    'adresse' => 'Plateau, Dakar',
                    'role' => 'medecin'
                ],
                'medecin' => [
                    'specialite_id' => $specialites->where('nom', 'Cardiologie')->first()->id,
                    'numero_ordre' => 'SN001234',
                    'diplomes' => 'Doctorat en Médecine - Université Cheikh Anta Diop, Spécialisation Cardiologie - Université de Bordeaux',
                    'experience_annees' => 15,
                    'presentation' => 'Cardiologue expérimenté, spécialisé dans les maladies cardiovasculaires et la prévention.',
                    'cabinet_nom' => 'Clinique du Cœur',
                    'cabinet_adresse' => 'Avenue Léopold Sédar Senghor, Plateau, Dakar',
                    'prix_consultation' => 45000,
                    'duree_consultation' => 30,
                    'accepte_paiement_ligne' => true,
                    'horaires_travail' => [
                        'lundi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'mardi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'mercredi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'jeudi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'vendredi' => ['debut' => '09:00', 'fin' => '17:00']
                    ]
                ]
            ],
            [
                'user' => [
                    'nom' => 'Kane',
                    'prenom' => 'Dr. Aicha',
                    'email' => 'dr.kane@clinic.com',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 234 22 22',
                    'adresse' => 'Mermoz, Dakar',
                    'role' => 'medecin'
                ],
                'medecin' => [
                    'specialite_id' => $specialites->where('nom', 'Pédiatrie')->first()->id,
                    'numero_ordre' => 'SN001235',
                    'diplomes' => 'Doctorat en Médecine - UCAD, Spécialisation Pédiatrie - CHU Aristide Le Dantec',
                    'experience_annees' => 12,
                    'presentation' => 'Pédiatre dévoué au bien-être des enfants, consultations et vaccinations.',
                    'cabinet_nom' => 'Cabinet Pédiatrique Mermoz',
                    'cabinet_adresse' => 'Route de Mermoz, Dakar',
                    'prix_consultation' => 30000,
                    'duree_consultation' => 30,
                    'accepte_paiement_ligne' => true,
                    'horaires_travail' => [
                        'lundi' => ['debut' => '08:00', 'fin' => '16:00'],
                        'mardi' => ['debut' => '08:00', 'fin' => '16:00'],
                        'mercredi' => ['debut' => '08:00', 'fin' => '16:00'],
                        'jeudi' => ['debut' => '08:00', 'fin' => '16:00'],
                        'vendredi' => ['debut' => '08:00', 'fin' => '16:00'],
                        'samedi' => ['debut' => '09:00', 'fin' => '12:00']
                    ]
                ]
            ],
            [
                'user' => [
                    'nom' => 'Mbaye',
                    'prenom' => 'Dr. Cheikh',
                    'email' => 'dr.mbaye@clinic.com',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 234 33 33',
                    'adresse' => 'Fann, Dakar',
                    'role' => 'medecin'
                ],
                'medecin' => [
                    'specialite_id' => $specialites->where('nom', 'Médecine Générale')->first()->id,
                    'numero_ordre' => 'SN001236',
                    'diplomes' => 'Doctorat en Médecine Générale - UCAD',
                    'experience_annees' => 8,
                    'presentation' => 'Médecin généraliste pour toute la famille, soins de première ligne.',
                    'cabinet_nom' => 'Cabinet Médical Fann',
                    'cabinet_adresse' => 'Fann Résidence, Dakar',
                    'prix_consultation' => 25000,
                    'duree_consultation' => 20,
                    'accepte_paiement_ligne' => true,
                    'horaires_travail' => [
                        'lundi' => ['debut' => '09:00', 'fin' => '18:00'],
                        'mardi' => ['debut' => '09:00', 'fin' => '18:00'],
                        'mercredi' => ['debut' => '09:00', 'fin' => '18:00'],
                        'jeudi' => ['debut' => '09:00', 'fin' => '18:00'],
                        'vendredi' => ['debut' => '09:00', 'fin' => '18:00']
                    ]
                ]
            ],
            [
                'user' => [
                    'nom' => 'Ba',
                    'prenom' => 'Dr. Marieme',
                    'email' => 'dr.ba@clinic.com',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 234 44 44',
                    'adresse' => 'Almadies, Dakar',
                    'role' => 'medecin'
                ],
                'medecin' => [
                    'specialite_id' => $specialites->where('nom', 'Gynécologie')->first()->id,
                    'numero_ordre' => 'SN001237',
                    'diplomes' => 'Doctorat en Médecine - UCAD, Spécialisation Gynécologie-Obstétrique - Hôpital Principal',
                    'experience_annees' => 10,
                    'presentation' => 'Gynécologue spécialisée dans le suivi de la femme et la maternité.',
                    'cabinet_nom' => 'Centre Gynécologique Almadies',
                    'cabinet_adresse' => 'Route des Almadies, Dakar',
                    'prix_consultation' => 40000,
                    'duree_consultation' => 30,
                    'accepte_paiement_ligne' => true,
                    'horaires_travail' => [
                        'lundi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'mardi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'jeudi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'vendredi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'samedi' => ['debut' => '09:00', 'fin' => '13:00']
                    ]
                ]
            ],
            [
                'user' => [
                    'nom' => 'Gueye',
                    'prenom' => 'Dr. Ousmane',
                    'email' => 'dr.gueye@clinic.com',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 234 55 55',
                    'adresse' => 'Point E, Dakar',
                    'role' => 'medecin'
                ],
                'medecin' => [
                    'specialite_id' => $specialites->where('nom', 'Ophtalmologie')->first()->id,
                    'numero_ordre' => 'SN001238',
                    'diplomes' => 'Doctorat en Médecine - UCAD, Spécialisation Ophtalmologie - Hôpital Aristide Le Dantec',
                    'experience_annees' => 7,
                    'presentation' => 'Ophtalmologue spécialisé dans les troubles de la vision et chirurgie oculaire.',
                    'cabinet_nom' => 'Centre Ophtalmologique Point E',
                    'cabinet_adresse' => 'Point E, Dakar',
                    'prix_consultation' => 35000,
                    'duree_consultation' => 25,
                    'accepte_paiement_ligne' => true,
                    'horaires_travail' => [
                        'lundi' => ['debut' => '08:30', 'fin' => '17:30'],
                        'mardi' => ['debut' => '08:30', 'fin' => '17:30'],
                        'mercredi' => ['debut' => '08:30', 'fin' => '17:30'],
                        'jeudi' => ['debut' => '08:30', 'fin' => '17:30'],
                        'vendredi' => ['debut' => '08:30', 'fin' => '17:30']
                    ]
                ]
            ]
        ];

        foreach ($medecins as $data) {
            $user = User::create($data['user']);
            Medecin::create(array_merge($data['medecin'], ['user_id' => $user->id]));
        }
    }
}
