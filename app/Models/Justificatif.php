<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Justificatif extends Model
{
    use HasFactory;

    protected $fillable = [
        'rendez_vous_id', 'numero_justificatif', 'chemin_fichier',
        'nom_fichier', 'qr_code', 'envoye_email', 'genere_at'
    ];

    protected $casts = [
        'envoye_email' => 'boolean',
        'genere_at' => 'datetime',
    ];

    public function rendezVous()
    {
        return $this->belongsTo(RendezVous::class);
    }
}
