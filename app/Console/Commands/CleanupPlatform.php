<?php
// app/Console/Commands/CleanupPlatform.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RendezVous;
use App\Models\Paiement;
use App\Models\Justificatif;
use App\Models\Disponibilite;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class CleanupPlatform extends Command
{
    protected $signature = 'platform:cleanup
                          {--dry-run : Afficher ce qui serait nettoyé sans l\'exécuter}
                          {--force : Forcer le nettoyage sans demander confirmation}';

    protected $description = 'Nettoyer la plateforme : anciens RDV, fichiers orphelins, etc.';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');

        $this->info('🧹 Début du nettoyage de la plateforme médicale');

        if ($dryRun) {
            $this->warn('MODE DRY-RUN : Aucune modification ne sera effectuée');
        }

        // Nettoyer les anciens rendez-vous annulés
        $this->cleanupOldCancelledAppointments($dryRun);

        // Nettoyer les anciennes disponibilités
        $this->cleanupOldAvailabilities($dryRun);

        // Nettoyer les paiements échoués anciens
        $this->cleanupOldFailedPayments($dryRun);

        // Nettoyer les fichiers orphelins
        $this->cleanupOrphanedFiles($dryRun);

        // Nettoyer les sessions et caches
        $this->cleanupCaches($dryRun);

        // Optimiser la base de données
        $this->optimizeDatabase($dryRun);

        $this->info('✅ Nettoyage terminé avec succès !');

        return Command::SUCCESS;
    }

    /**
     * Nettoyer les anciens rendez-vous annulés (plus de 6 mois)
     */
    private function cleanupOldCancelledAppointments(bool $dryRun): void
    {
        $this->info("\n🗓️  Nettoyage des anciens rendez-vous annulés...");

        $cutoffDate = Carbon::now()->subMonths(6);

        $query = RendezVous::where('statut', 'annule')
            ->where('date_annulation', '<', $cutoffDate)
            ->whereDoesntHave('justificatif'); // Garder ceux qui ont un justificatif

        $count = $query->count();

        if ($count > 0) {
            $this->line("Trouvé {$count} rendez-vous annulés à supprimer");

            if (!$dryRun) {
                if ($this->confirm("Supprimer ces {$count} anciens rendez-vous annulés ?", true)) {
                    $deleted = $query->delete();
                    $this->info("✅ {$deleted} rendez-vous supprimés");
                } else {
                    $this->warn("⏭️  Suppression des RDV annulés ignorée");
                }
            }
        } else {
            $this->line("Aucun ancien rendez-vous annulé à nettoyer");
        }
    }

    /**
     * Nettoyer les anciennes disponibilités (plus de 3 mois dans le passé)
     */
    private function cleanupOldAvailabilities(bool $dryRun): void
    {
        $this->info("\n📅 Nettoyage des anciennes disponibilités...");

        $cutoffDate = Carbon::now()->subMonths(3);

        $query = Disponibilite::where('date', '<', $cutoffDate);
        $count = $query->count();

        if ($count > 0) {
            $this->line("Trouvé {$count} anciennes disponibilités à supprimer");

            if (!$dryRun) {
                if ($this->confirm("Supprimer ces {$count} anciennes disponibilités ?", true)) {
                    $deleted = $query->delete();
                    $this->info("✅ {$deleted} disponibilités supprimées");
                } else {
                    $this->warn("⏭️  Suppression des disponibilités ignorée");
                }
            }
        } else {
            $this->line("Aucune ancienne disponibilité à nettoyer");
        }
    }

    /**
     * Nettoyer les paiements échoués anciens (plus de 1 mois)
     */
    private function cleanupOldFailedPayments(bool $dryRun): void
    {
        $this->info("\n💳 Nettoyage des anciens paiements échoués...");

        $cutoffDate = Carbon::now()->subMonth();

        $query = Paiement::where('statut', 'echoue')
            ->where('created_at', '<', $cutoffDate);

        $count = $query->count();

        if ($count > 0) {
            $this->line("Trouvé {$count} paiements échoués à supprimer");

            if (!$dryRun) {
                if ($this->confirm("Supprimer ces {$count} paiements échoués ?", true)) {
                    $deleted = $query->delete();
                    $this->info("✅ {$deleted} paiements échoués supprimés");
                } else {
                    $this->warn("⏭️  Suppression des paiements échoués ignorée");
                }
            }
        } else {
            $this->line("Aucun ancien paiement échoué à nettoyer");
        }
    }

    /**
     * Nettoyer les fichiers orphelins (PDF, QR codes sans référence en BD)
     */
    private function cleanupOrphanedFiles(bool $dryRun): void
    {
        $this->info("\n📁 Nettoyage des fichiers orphelins...");

        // Nettoyer les justificatifs orphelins
        $justificatifsFiles = Storage::allFiles('justificatifs');
        $orphanedJustificatifs = [];

        foreach ($justificatifsFiles as $file) {
            $fileName = basename($file);
            $exists = Justificatif::where('nom_fichier', $fileName)->exists();

            if (!$exists) {
                $orphanedJustificatifs[] = $file;
            }
        }

        if (!empty($orphanedJustificatifs)) {
            $count = count($orphanedJustificatifs);
            $this->line("Trouvé {$count} fichiers justificatifs orphelins");

            if (!$dryRun) {
                if ($this->confirm("Supprimer ces {$count} fichiers orphelins ?", true)) {
                    Storage::delete($orphanedJustificatifs);
                    $this->info("✅ {$count} fichiers justificatifs supprimés");
                } else {
                    $this->warn("⏭️  Suppression des fichiers orphelins ignorée");
                }
            }
        }

        // Nettoyer les QR codes orphelins
        $qrFiles = Storage::allFiles('qrcodes');
        $orphanedQRCodes = [];

        foreach ($qrFiles as $file) {
            $exists = Justificatif::where('qr_code_image', $file)->exists();

            if (!$exists) {
                $orphanedQRCodes[] = $file;
            }
        }

        if (!empty($orphanedQRCodes)) {
            $count = count($orphanedQRCodes);
            $this->line("Trouvé {$count} QR codes orphelins");

            if (!$dryRun) {
                if ($this->confirm("Supprimer ces {$count} QR codes orphelins ?", true)) {
                    Storage::delete($orphanedQRCodes);
                    $this->info("✅ {$count} QR codes supprimés");
                } else {
                    $this->warn("⏭️  Suppression des QR codes orphelins ignorée");
                }
            }
        }

        if (empty($orphanedJustificatifs) && empty($orphanedQRCodes)) {
            $this->line("Aucun fichier orphelin trouvé");
        }
    }

    /**
     * Nettoyer les caches et sessions
     */
    private function cleanupCaches(bool $dryRun): void
    {
        $this->info("\n🗂️  Nettoyage des caches...");

        if (!$dryRun) {
            // Nettoyer le cache de l'application
            $this->call('cache:clear');

            // Nettoyer les vues compilées
            $this->call('view:clear');

            // Nettoyer les routes cachées
            $this->call('route:clear');

            // Nettoyer la configuration cachée
            $this->call('config:clear');

            $this->info("✅ Caches nettoyés");
        } else {
            $this->line("Nettoyage des caches : cache:clear, view:clear, route:clear, config:clear");
        }
    }

    /**
     * Optimiser la base de données
     */
    private function optimizeDatabase(bool $dryRun): void
    {
        $this->info("\n🗄️  Optimisation de la base de données...");

        if (!$dryRun) {
            try {
                // Analyser et optimiser les tables principales
                $tables = [
                    'users', 'patients', 'medecins', 'specialites',
                    'rendez_vous', 'paiements', 'justificatifs', 'disponibilites'
                ];

                foreach ($tables as $table) {
                    DB::statement("ANALYZE $table");
                    $this->line("✅ Table {$table} analysée");
                }

                // Nettoyer les statistiques PostgreSQL
                DB::statement('VACUUM ANALYZE');

                $this->info("✅ Base de données optimisée");

            } catch (\Exception $e) {
                $this->error("Erreur lors de l'optimisation : " . $e->getMessage());
            }
        } else {
            $this->line("Optimisation BD : ANALYZE tables + VACUUM ANALYZE");
        }
    }
}
