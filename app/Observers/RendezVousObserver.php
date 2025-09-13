<?php
// app/Observers/RendezVousObserver.php

namespace App\Observers;

use App\Models\RendezVous;
use App\Services\PDFService;
use Illuminate\Support\Facades\Log;

class RendezVousObserver
{
    private PDFService $pdfService;

    public function __construct(PDFService $pdfService)
    {
        $this->pdfService = $pdfService;
    }

    /**
     * Handle the RendezVous "created" event.
     */
    public function created(RendezVous $rendezVous): void
    {
        Log::info('Nouveau rendez-vous créé', [
            'rdv_id' => $rendezVous->id,
            'numero_rdv' => $rendezVous->numero_rdv,
            'patient_id' => $rendezVous->patient_id,
            'medecin_id' => $rendezVous->medecin_id,
        ]);

        // Envoyer une notification de confirmation par email (optionnel)
        // $this->envoyerNotificationCreation($rendezVous);
    }

    /**
     * Handle the RendezVous "updated" event.
     */
    public function updated(RendezVous $rendezVous): void
    {
        // Si le rendez-vous passe à confirmé, générer automatiquement le justificatif
        if ($rendezVous->wasChanged('statut') && $rendezVous->statut === 'confirme') {
            $this->genererJustificatifAutomatique($rendezVous);
        }

        // Si le statut change, notifier les parties concernées
        if ($rendezVous->wasChanged('statut')) {
            Log::info('Statut du rendez-vous changé', [
                'rdv_id' => $rendezVous->id,
                'ancien_statut' => $rendezVous->getOriginal('statut'),
                'nouveau_statut' => $rendezVous->statut,
            ]);

            // $this->envoyerNotificationChangementStatut($rendezVous);
        }
    }

    /**
     * Handle the RendezVous "deleted" event.
     */
    public function deleted(RendezVous $rendezVous): void
    {
        Log::info('Rendez-vous supprimé', [
            'rdv_id' => $rendezVous->id,
            'numero_rdv' => $rendezVous->numero_rdv,
        ]);
    }

    /**
     * Générer automatiquement le justificatif si configuré
     */
    private function genererJustificatifAutomatique(RendezVous $rendezVous): void
    {
        if (config('services.medical_platform.justificatif.auto_generate', true)) {
            try {
                $justificatif = $this->pdfService->genererJustificatif($rendezVous);

                Log::info('Justificatif généré automatiquement', [
                    'rdv_id' => $rendezVous->id,
                    'justificatif_id' => $justificatif->id,
                ]);

                // Envoyer automatiquement par email si configuré
                if (config('services.medical_platform.justificatif.auto_email', false)) {
                    $this->pdfService->envoyerJustificatifParEmail(
                        $justificatif,
                        $rendezVous->patient->user->email
                    );
                }

            } catch (\Exception $e) {
                Log::error('Erreur lors de la génération automatique du justificatif', [
                    'rdv_id' => $rendezVous->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Envoyer notification de création (à implémenter avec Laravel Notifications)
     */
    private function envoyerNotificationCreation(RendezVous $rendezVous): void
    {
        // Ici vous pouvez implémenter l'envoi de notifications
        // Exemple avec Laravel Notifications:

        // $rendezVous->patient->user->notify(new RendezVousConfirme($rendezVous));
        // $rendezVous->medecin->user->notify(new NouveauRendezVous($rendezVous));
    }

    /**
     * Envoyer notification de changement de statut
     */
    private function envoyerNotificationChangementStatut(RendezVous $rendezVous): void
    {
        // Implémenter selon le nouveau statut
        switch ($rendezVous->statut) {
            case 'confirme':
                // Notifier le patient que son RDV est confirmé
                break;
            case 'annule':
                // Notifier les deux parties de l'annulation
                break;
            case 'termine':
                // Demander un avis au patient
                break;
        }
    }
}
