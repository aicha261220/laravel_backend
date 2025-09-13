<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\RendezVous;
use App\Models\Justificatif;
use App\Services\PDFService;
use App\Services\QRCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class JustificatifController extends Controller
{
    protected $pdfService;
    protected $qrCodeService;

    public function __construct(PDFService $pdfService, QRCodeService $qrCodeService)
    {
        $this->pdfService = $pdfService;
        $this->qrCodeService = $qrCodeService;
    }

    public function generer($rendezVousId, Request $request)
    {
        try {
            $rendezVous = RendezVous::with(['patient.user', 'medecin.user', 'medecin.specialite'])
                ->findOrFail($rendezVousId);

            $user = $request->user();

            // Vérifier les permissions
            if ($user->isPatient() && $rendezVous->patient_id !== $user->patient->id) {
                return response()->json(['success' => false, 'message' => 'Non autorisé'], 403);
            }

            if ($user->isMedecin() && $rendezVous->medecin_id !== $user->medecin->id) {
                return response()->json(['success' => false, 'message' => 'Non autorisé'], 403);
            }

            // Vérifier si un justificatif existe déjà
            $justificatif = $rendezVous->justificatif;
            if (!$justificatif) {
                $numeroJustificatif = 'JUST-' . strtoupper(Str::random(10));

                // Générer le QR Code
                $qrCode = $this->qrCodeService->generer([
                    'reference' => $rendezVous->reference,
                    'numero_justificatif' => $numeroJustificatif,
                    'patient' => $rendezVous->patient->user->nom_complet,
                    'medecin' => $rendezVous->medecin->user->nom_complet
                ]);

                // Générer le PDF
                $pdfData = $this->pdfService->genererJustificatif($rendezVous, $numeroJustificatif, $qrCode);

                $justificatif = Justificatif::create([
                    'rendez_vous_id' => $rendezVous->id,
                    'numero_justificatif' => $numeroJustificatif,
                    'chemin_fichier' => $pdfData['chemin'],
                    'nom_fichier' => $pdfData['nom'],
                    'qr_code' => $qrCode,
                    'genere_at' => now()
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => $justificatif,
                'download_url' => route('justificatif.telecharger', $justificatif->id)
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la génération',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function telecharger($id, Request $request)
    {
        $justificatif = Justificatif::findOrFail($id);
        $rendezVous = $justificatif->rendezVous;
        $user = $request->user();

        // Vérifier les permissions
        if ($user->isPatient() && $rendezVous->patient_id !== $user->patient->id) {
            abort(403, 'Non autorisé');
        }

        if ($user->isMedecin() && $rendezVous->medecin_id !== $user->medecin->id) {
            abort(403, 'Non autorisé');
        }

        $cheminComplet = storage_path('app/public/' . $justificatif->chemin_fichier);

        if (!file_exists($cheminComplet)) {
            abort(404, 'Fichier non trouvé');
        }

        return response()->download($cheminComplet, $justificatif->nom_fichier);
    }
}
