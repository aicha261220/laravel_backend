<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class PDFService
{
    public function genererJustificatif($rendezVous, $numeroJustificatif, $qrCode)
    {
        $data = [
            'rendezVous' => $rendezVous,
            'numeroJustificatif' => $numeroJustificatif,
            'qrCode' => $qrCode,
            'dateGeneration' => now()->format('d/m/Y H:i')
        ];

        $pdf = Pdf::loadView('pdf.justificatif', $data);
        $pdf->setPaper('A4', 'portrait');

        $nomFichier = 'justificatif_' . $numeroJustificatif . '.pdf';
        $cheminFichier = 'justificatifs/' . $nomFichier;
        $cheminComplet = storage_path('app/public/' . $cheminFichier);

        // Créer le dossier s'il n'existe pas
        $dossier = dirname($cheminComplet);
        if (!file_exists($dossier)) {
            mkdir($dossier, 0755, true);
        }

        // Sauvegarder le PDF
        $pdf->save($cheminComplet);

        return [
            'chemin' => $cheminFichier,
            'nom' => $nomFichier,
            'taille' => filesize($cheminComplet)
        ];
    }
}
