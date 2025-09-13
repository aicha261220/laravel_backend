<?php
// app/Observers/PaiementObserver.php

namespace App\Observers;

use App\Models\Paiement;
use Illuminate\Support\Facades\Log;

class PaiementObserver
{
    /**
     * Handle the Paiement "created" event.
     */
    public function created(Paiement $paiement): void
    {
        Log::info('Nouveau paiement créé', [
            'paiement_id' => $paiement->id,
            'numero_transaction' => $paiement->numero_transaction,
            'montant' => $paiement->montant,
            'methode' => $paiement->methode,
        ]);
    }

    /**
     * Handle the Paiement "updated" event.
     */
    public function updated(Paiement $paiement): void
    {
        // Si le paiement passe à réussi
        if ($paiement->wasChanged('statut') && $paiement->statut === 'reussi') {
            $this->traiterPaiementReussi($paiement);
        }

        // Si le paiement échoue
        if ($paiement->wasChanged('statut') && $paiement->statut === 'echoue') {
            $this->traiterPaiementEchoue($paiement);
        }

        // Si le paiement est remboursé
        if ($paiement->wasChanged('statut') && $paiement->statut === 'rembourse') {
            $this->traiterRemboursement($paiement);
        }

        Log::info('Statut du paiement changé', [
            'paiement_id' => $paiement->id,
            'ancien_statut' => $paiement->getOriginal('statut'),
            'nouveau_statut' => $paiement->statut,
        ]);
    }

    /**
     * Handle the Paiement "deleted" event.
     */
    public function deleted(Paiement $paiement): void
    {
        Log::info('Paiement supprimé', [
            'paiement_id' => $paiement->id,
            'numero_transaction' => $paiement->numero_transaction,
        ]);
    }

    /**
     * Traiter un paiement réussi
     */
    private function traiterPaiementReussi(Paiement $paiement): void
    {
        try {
            // Mettre à jour le statut du rendez-vous
            $rendezVous = $paiement->rendezVous;
            if ($rendezVous) {
                $rendezVous->update([
                    'statut_paiement' => 'paye',
                    'mode_paiement' => 'en_ligne',
                ]);

                // Si le RDV était en attente de paiement, le confirmer automatiquement
                if ($rendezVous->statut === 'en_attente' &&
                    config('services.medical_platform.payment.auto_confirm_payment', true)) {
                    $rendezVous->confirmer();
                }

                Log::info('Paiement réussi - RDV mis à jour', [
                    'paiement_id' => $paiement->id,
                    'rdv_id' => $rendezVous->id,
                    'nouveau_statut_rdv' => $rendezVous->statut,
                ]);

                // Envoyer notifications
                // $this->envoyerNotificationPaiementReussi($paiement);
            }

        } catch (\Exception $e) {
            Log::error('Erreur lors du traitement du paiement réussi', [
                'paiement_id' => $paiement->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Traiter un paiement échoué
     */
    private function traiterPaiementEchoue(Paiement $paiement): void
    {
        try {
            $rendezVous = $paiement->rendezVous;
            if ($rendezVous && $rendezVous->mode_paiement === 'en_ligne') {
                // Remettre le RDV en attente de paiement
                $rendezVous->update([
                    'statut_paiement' => 'en_attente',
                ]);

                Log::info('Paiement échoué - RDV remis en attente', [
                    'paiement_id' => $paiement->id,
                    'rdv_id' => $rendezVous->id,
                ]);

                // Envoyer notification d'échec
                // $this->envoyerNotificationPaiementEchoue($paiement);
            }

        } catch (\Exception $e) {
            Log::error('Erreur lors du traitement du paiement échoué', [
                'paiement_id' => $paiement->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Traiter un remboursement
     */
    private function traiterRemboursement(Paiement $paiement): void
    {
        try {
            $rendezVous = $paiement->rendezVous;
            if ($rendezVous) {
                $rendezVous->update([
                    'statut_paiement' => 'rembourse',
                ]);

                // Si le RDV n'est pas encore passé, l'annuler
                if ($rendezVous->date_rdv > now() &&
                    in_array($rendezVous->statut, ['en_attente', 'confirme'])) {
                    $rendezVous->annuler('Remboursement effectué');
                }

                Log::info('Remboursement traité', [
                    'paiement_id' => $paiement->id,
                    'rdv_id' => $rendezVous->id,
                    'montant_rembourse' => $paiement->montant,
                ]);

                // Envoyer notification de remboursement
                // $this->envoyerNotificationRemboursement($paiement);
            }

        } catch (\Exception $e) {
            Log::error('Erreur lors du traitement du remboursement', [
                'paiement_id' => $paiement->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Envoyer notification de paiement réussi
     */
    private function envoyerNotificationPaiementReussi(Paiement $paiement): void
    {
        // Implémenter avec Laravel Notifications
        // $paiement->patient->user->notify(new PaiementReussi($paiement));
    }

    /**
     * Envoyer notification de paiement échoué
     */
    private function envoyerNotificationPaiementEchoue(Paiement $paiement): void
    {
        // $paiement->patient->user->notify(new PaiementEchoue($paiement));
    }

    /**
     * Envoyer notification de remboursement
     */
    private function envoyerNotificationRemboursement(Paiement $paiement): void
    {
        // $paiement->patient->user->notify(new RemboursementEffectue($paiement));
    }
}
