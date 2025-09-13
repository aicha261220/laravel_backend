<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Medecin;
use App\Models\Specialite;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;

class MedecinController extends Controller
{
    public function index(Request $request)
    {
        $query = Medecin::with(['user', 'specialite'])
            ->where('disponible', true);

        // Filtres
        if ($request->has('specialite_id')) {
            $query->where('specialite_id', $request->specialite_id);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('nom', 'ILIKE', "%{$search}%")
                    ->orWhere('prenom', 'ILIKE', "%{$search}%");
            });
        }

        if ($request->has('ville')) {
            $ville = $request->ville;
            $query->whereHas('user', function ($q) use ($ville) {
                $q->where('adresse', 'ILIKE', "%{$ville}%");
            });
        }

        $medecins = $query->paginate(12);

        return response()->json([
            'success' => true,
            'data' => $medecins
        ]);
    }

    public function show($id)
    {
        $medecin = Medecin::with(['user', 'specialite', 'rendezVousConfirmes'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $medecin
        ]);
    }

    public function updateProfil(Request $request)
    {
        $user = $request->user();
        if (!$user->isMedecin()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        $medecin = $user->medecin;

        $validated = $request->validate([
            'presentation' => 'nullable|string',
            'cabinet_nom' => 'nullable|string|max:255',
            'cabinet_adresse' => 'nullable|string',
            'prix_consultation' => 'nullable|numeric|min:0',
            'duree_consultation' => 'nullable|integer|min:15|max:120',
            'accepte_paiement_ligne' => 'boolean',
            // Validation pour les horaires de travail
            'horaires_travail' => 'nullable|array',
        ]);

        // Validation supplémentaire pour les horaires si présents
        if (isset($validated['horaires_travail']) && !empty($validated['horaires_travail'])) {
            foreach ($validated['horaires_travail'] as $jour => $horaires) {
                if (isset($horaires['debut']) && isset($horaires['fin'])) {
                    if ($horaires['debut'] >= $horaires['fin']) {
                        return response()->json([
                            'success' => false,
                            'message' => "L'heure de fin doit être après l'heure de début pour le {$jour}"
                        ], 422);
                    }
                }
            }
        }

        // Logging pour debug
        Log::info('Mise à jour profil médecin', [
            'medecin_id' => $medecin->id,
            'data' => $validated
        ]);

        // Mise à jour du médecin
        $medecin->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profil mis à jour avec succès',
            'data' => $medecin->fresh(['user', 'specialite'])
        ]);
    }

    public function updateDisponibilite(Request $request)
    {
        $user = $request->user();
        if (!$user->isMedecin()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        $medecin = $user->medecin;

        $validated = $request->validate([
            'disponible' => 'required|boolean'
        ]);

        $medecin->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Disponibilité mise à jour avec succès',
            'data' => $medecin->fresh()
        ]);
    }

    /**
     * Méthode spécifique pour mettre à jour uniquement les disponibilités/horaires
     * Route: PUT /medecin/disponibilites
     */
    public function updateDisponibilites(Request $request)
    {
        $user = $request->user();
        if (!$user->isMedecin()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        $medecin = $user->medecin;

        // Validation des données
        $validated = $request->validate([
            'duree_consultation' => 'required|integer|min:15|max:120',
            'horaires_travail' => 'required|array',
        ], [
            'duree_consultation.required' => 'La durée de consultation est requise',
            'duree_consultation.min' => 'La durée de consultation doit être d\'au moins 15 minutes',
            'duree_consultation.max' => 'La durée de consultation ne peut pas dépasser 120 minutes',
            'horaires_travail.required' => 'Les horaires de travail sont requis',
        ]);

        // Validation des horaires - vérifier que chaque jour actif a des horaires valides
        foreach ($validated['horaires_travail'] as $jour => $horaires) {
            if (isset($horaires['debut']) && isset($horaires['fin'])) {
                // Validation du format des heures
                if (!preg_match('/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/', $horaires['debut'])) {
                    return response()->json([
                        'success' => false,
                        'message' => "Format d'heure invalide pour le début du {$jour}",
                        'errors' => [
                            "horaires_travail.{$jour}.debut" => ["Format d'heure invalide (HH:MM attendu)"]
                        ]
                    ], 422);
                }

                if (!preg_match('/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/', $horaires['fin'])) {
                    return response()->json([
                        'success' => false,
                        'message' => "Format d'heure invalide pour la fin du {$jour}",
                        'errors' => [
                            "horaires_travail.{$jour}.fin" => ["Format d'heure invalide (HH:MM attendu)"]
                        ]
                    ], 422);
                }

                // Vérifier que l'heure de fin est après le début
                if ($horaires['debut'] >= $horaires['fin']) {
                    return response()->json([
                        'success' => false,
                        'message' => "L'heure de fin doit être après l'heure de début pour le {$jour}",
                        'errors' => [
                            "horaires_travail.{$jour}" => ["Horaire invalide pour ce jour"]
                        ]
                    ], 422);
                }
            }
        }

        // Logging pour debug
        Log::info('Mise à jour disponibilités médecin', [
            'medecin_id' => $medecin->id,
            'duree_consultation' => $validated['duree_consultation'],
            'horaires_travail' => $validated['horaires_travail']
        ]);

        try {
            // Mise à jour en base
            $medecin->update([
                'duree_consultation' => $validated['duree_consultation'],
                'horaires_travail' => $validated['horaires_travail']
            ]);

            // Vérifier que la sauvegarde a bien eu lieu
            $medecin->refresh();

            Log::info('Disponibilités sauvegardées avec succès', [
                'medecin_id' => $medecin->id,
                'horaires_saved' => $medecin->horaires_travail
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Disponibilités mises à jour avec succès',
                'data' => [
                    'duree_consultation' => $medecin->duree_consultation,
                    'horaires_travail' => $medecin->horaires_travail
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la sauvegarde des disponibilités', [
                'medecin_id' => $medecin->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la sauvegarde des disponibilités',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function statistiques(Request $request)
    {
        $user = $request->user();
        if (!$user->isMedecin()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        $medecin = $user->medecin;
        $stats = [
            'total_rdv' => $medecin->rendezVous()->count(),
            'rdv_confirmes' => $medecin->rendezVous()->where('statut', 'confirme')->count(),
            'rdv_ce_mois' => $medecin->rendezVous()
                ->whereMonth('date_heure', now()->month)
                ->count(),
            'revenus_mois' => $medecin->rendezVous()
                ->whereMonth('date_heure', now()->month)
                ->where('statut_paiement', 'paye')
                ->sum('montant')
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}
