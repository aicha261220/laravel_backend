<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\RendezVousRequest;
use App\Models\RendezVous;
use App\Models\Medecin;
use App\Models\Patient;
use Illuminate\Http\Request;
use Carbon\Carbon;

class RendezVousController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = RendezVous::with(['patient.user', 'medecin.user', 'medecin.specialite']);

        if ($user->isPatient()) {
            $patient = $user->patient;
            $query->where('patient_id', $patient->id);
        } elseif ($user->isMedecin()) {
            $medecin = $user->medecin;
            $query->where('medecin_id', $medecin->id);
        }

        $rendezVous = $query->orderBy('date_heure', 'desc')->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $rendezVous
        ]);
    }

    public function store(RendezVousRequest $request)
    {
        try {
            $user = $request->user();
            if (!$user->isPatient()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Seuls les patients peuvent prendre rendez-vous'
                ], 403);
            }

            $patient = $user->patient;
            $medecin = Medecin::findOrFail($request->medecin_id);

            // Vérifier la disponibilité
            $dateHeure = Carbon::parse($request->date_heure);
            $conflit = RendezVous::where('medecin_id', $medecin->id)
                ->where('date_heure', $dateHeure)
                ->where('statut', '!=', 'annule')
                ->exists();

            if ($conflit) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ce créneau n\'est pas disponible'
                ], 400);
            }

            $rendezVous = RendezVous::create([
                'patient_id' => $patient->id,
                'medecin_id' => $medecin->id,
                'date_heure' => $dateHeure,
                'duree' => $medecin->duree_consultation,
                'motif' => $request->motif,
                'type_paiement' => $request->type_paiement,
                'montant' => $medecin->prix_consultation
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Rendez-vous créé avec succès',
                'data' => $rendezVous->load(['medecin.user', 'medecin.specialite'])
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du rendez-vous',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($id, Request $request)
    {
        $user = $request->user();
        $rendezVous = RendezVous::with(['patient.user', 'medecin.user', 'medecin.specialite', 'paiement'])
            ->findOrFail($id);

        // Vérifier les permissions
        if ($user->isPatient() && $rendezVous->patient_id !== $user->patient->id) {
            return response()->json(['success' => false, 'message' => 'Non autorisé'], 403);
        }

        if ($user->isMedecin() && $rendezVous->medecin_id !== $user->medecin->id) {
            return response()->json(['success' => false, 'message' => 'Non autorisé'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $rendezVous
        ]);
    }

    public function confirmer($id, Request $request)
    {
        $user = $request->user();
        if (!$user->isMedecin()) {
            return response()->json([
                'success' => false,
                'message' => 'Seuls les médecins peuvent confirmer les rendez-vous'
            ], 403);
        }

        $rendezVous = RendezVous::where('medecin_id', $user->medecin->id)
            ->findOrFail($id);

        $rendezVous->confirmer();

        return response()->json([
            'success' => true,
            'message' => 'Rendez-vous confirmé',
            'data' => $rendezVous->fresh()
        ]);
    }

    public function annuler($id, Request $request)
    {
        $user = $request->user();
        $rendezVous = RendezVous::findOrFail($id);

        // Vérifier les permissions
        if ($user->isPatient() && $rendezVous->patient_id !== $user->patient->id) {
            return response()->json(['success' => false, 'message' => 'Non autorisé'], 403);
        }

        if ($user->isMedecin() && $rendezVous->medecin_id !== $user->medecin->id) {
            return response()->json(['success' => false, 'message' => 'Non autorisé'], 403);
        }

        $rendezVous->annuler();

        return response()->json([
            'success' => true,
            'message' => 'Rendez-vous annulé',
            'data' => $rendezVous->fresh()
        ]);
    }

    public function creneauxDisponibles($medecinId, Request $request)
    {
        $date = $request->get('date', now()->format('Y-m-d'));
        $medecin = Medecin::findOrFail($medecinId);

        $rendezVousPris = RendezVous::where('medecin_id', $medecinId)
            ->whereDate('date_heure', $date)
            ->where('statut', '!=', 'annule')
            ->pluck('date_heure')
            ->map(function ($dateHeure) {
                return Carbon::parse($dateHeure)->format('H:i');
            })->toArray();

        // Générer les créneaux disponibles (exemple: 9h-17h par tranches de 30min)
        $creneaux = [];
        $debut = Carbon::parse($date . ' 09:00');
        $fin = Carbon::parse($date . ' 17:00');

        while ($debut < $fin) {
            $heure = $debut->format('H:i');
            if (!in_array($heure, $rendezVousPris)) {
                $creneaux[] = [
                    'heure' => $heure,
                    'datetime' => $debut->format('Y-m-d H:i:s'),
                    'disponible' => true
                ];
            }
            $debut->addMinutes($medecin->duree_consultation);
        }

        return response()->json([
            'success' => true,
            'data' => $creneaux
        ]);
    }

    /**
     * Marquer un rendez-vous comme terminé
     */
    public function terminer(Request $request, $id)
    {
        $user = $request->user();

        try {
            $rendezVous = RendezVous::findOrFail($id);

            // Vérifier les autorisations
            if ($user->isMedecin()) {
                // Le médecin peut terminer ses propres RDV
                if ($rendezVous->medecin_id !== $user->medecin->id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Non autorisé à modifier ce rendez-vous'
                    ], 403);
                }
            } elseif ($user->isPatient()) {
                // Le patient peut marquer ses propres RDV comme terminés (optionnel)
                if ($rendezVous->patient_id !== $user->patient->id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Non autorisé à modifier ce rendez-vous'
                    ], 403);
                }
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            // Vérifier que le RDV peut être terminé
            if (!in_array($rendezVous->statut, ['confirme'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Seuls les rendez-vous confirmés peuvent être marqués comme terminés'
                ], 422);
            }

            // Vérifier que la date du RDV est passée ou en cours
            $dateRdv = Carbon::parse($rendezVous->date_heure);
            $maintenant = Carbon::now();

            if ($dateRdv->isFuture()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de terminer un rendez-vous futur'
                ], 422);
            }

            // Mettre à jour le statut
            $rendezVous->update([
                'statut' => 'termine'
            ]);

            // Log pour suivi
            Log::info('Rendez-vous marqué comme terminé', [
                'rdv_id' => $rendezVous->id,
                'user_id' => $user->id,
                'user_role' => $user->role
            ]);

            // Charger les relations pour la réponse
            $rendezVous->load(['patient.user', 'medecin.user', 'medecin.specialite']);

            return response()->json([
                'success' => true,
                'message' => 'Rendez-vous marqué comme terminé avec succès',
                'data' => $rendezVous
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Rendez-vous non trouvé'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la finalisation du RDV', [
                'rdv_id' => $id,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la finalisation du rendez-vous'
            ], 500);
        }
    }
}
