<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    use HasFactory;

    protected $fillable = [
        'rendez_vous_id', 'patient_id', 'montant', 'methode',
        'statut', 'transaction_id', 'donnees_paiement', 'paye_at', 'notes'
    ];

    protected $casts = [
        'donnees_paiement' => 'array',
        'paye_at' => 'datetime',
        'montant' => 'decimal:2',
    ];

    public function rendezVous()
    {
        return $this->belongsTo(RendezVous::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function marquerPaye()
    {
        $this->update([
            'statut' => 'reussi',
            'paye_at' => now()
        ]);
    }
}
