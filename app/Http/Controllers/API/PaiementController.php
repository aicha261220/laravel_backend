<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaiementRequest;
use App\Models\RendezVous;
use App\Models\Paiement;
use App\Services\StripeService;
use Illuminate\Http\Request;

class PaiementController extends Controller
{
    protected $stripeService;

    public function __construct(StripeService $stripeService)
    {
        $this->stripeService = $stripeService;
    }

    public function creerPaiement(PaiementRequest $request)
    {
        try {
            $rendezVous = RendezVous::findOrFail($request->rendez_vous_id);

            // Vérifier que l'utilisateur peut payer ce RDV
            $user = $request->user();
            if (!$user->isPatient() || $rendezVous->patient_id !== $user->patient->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            if ($request->methode === 'stripe') {
                $paymentIntent = $this->stripeService->creerPaymentIntent(
                    $rendezVous->montant,
                    "Consultation - RDV {$rendezVous->reference}"
                );

                $paiement = Paiement::create([
                    'rendez_vous_id' => $rendezVous->id,
                    'patient_id' => $user->patient->id,
                    'montant' => $rendezVous->montant,
                    'methode' => 'stripe',
                    'statut' => 'en_attente',
                    'transaction_id' => $paymentIntent['id'],
                    'donnees_paiement' => $paymentIntent
                ]);

                return response()->json([
                    'success' => true,
                    'client_secret' => $paymentIntent['client_secret'],
                    'paiement_id' => $paiement->id
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Méthode de paiement non supportée'
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du paiement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function confirmerPaiement(Request $request, $paiementId)
    {
        try {
            $paiement = Paiement::findOrFail($paiementId);

            if ($paiement->methode === 'stripe') {
                $paymentIntent = $this->stripeService->recupererPaymentIntent($paiement->transaction_id);

                if ($paymentIntent['status'] === 'succeeded') {
                    $paiement->marquerPaye();
                    $paiement->rendezVous->update(['statut_paiement' => 'paye']);

                    return response()->json([
                        'success' => true,
                        'message' => 'Paiement confirmé'
                    ]);
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'Paiement non confirmé'
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la confirmation',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function historique(Request $request)
    {
        $user = $request->user();

        if ($user->isPatient()) {
            $paiements = Paiement::where('patient_id', $user->patient->id)
                ->with(['rendezVous.medecin.user'])
                ->orderBy('created_at', 'desc')
                ->paginate(10);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $paiements
        ]);
    }
}
