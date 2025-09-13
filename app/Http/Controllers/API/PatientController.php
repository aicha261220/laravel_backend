<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function updateProfil(Request $request)
    {
        $user = $request->user();
        if (!$user->isPatient()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        $patient = $user->patient;

        $validated = $request->validate([
            'date_naissance' => 'nullable|date',
            'sexe' => 'nullable|in:M,F',
            'profession' => 'nullable|string|max:255',
            'allergies' => 'nullable|string',
            'antecedents_medicaux' => 'nullable|string',
            'mutuelle' => 'nullable|string|max:255',
            'numero_securite_sociale' => 'nullable|string|max:15'
        ]);

        $patient->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profil mis à jour',
            'data' => $patient->fresh(['user'])
        ]);
    }

    public function mesRendezVous(Request $request)
    {
        $user = $request->user();
        if (!$user->isPatient()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        $rendezVous = $user->patient->rendezVous()
            ->with(['medecin.user', 'medecin.specialite', 'paiement'])
            ->orderBy('date_heure', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $rendezVous
        ]);
    }

    public function statistiques(Request $request)
    {
        $user = $request->user();
        if (!$user->isPatient()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        $patient = $user->patient;
        $stats = [
            'total_rdv' => $patient->rendezVous()->count(),
            'rdv_confirmes' => $patient->rendezVous()->where('statut', 'confirme')->count(),
            'rdv_ce_mois' => $patient->rendezVous()
                ->whereMonth('date_heure', now()->month)
                ->count(),
            'montant_depense' => $patient->paiements()
                ->where('statut', 'reussi')
                ->sum('montant')
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}
