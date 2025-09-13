<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class RendezVous extends Model
{
    use HasFactory;

    protected $table = 'rendez_vous';

    protected $fillable = [
        'patient_id', 'medecin_id', 'date_heure', 'duree', 'motif',
        'statut', 'type_paiement', 'statut_paiement', 'montant',
        'notes_medecin', 'confirme_at', 'annule_at', 'reference'
    ];

    protected $casts = [
        'date_heure' => 'datetime',
        'confirme_at' => 'datetime',
        'annule_at' => 'datetime',
        'montant' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($rendezVous) {
            $rendezVous->reference = 'RDV-' . strtoupper(Str::random(8));
        });
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function medecin()
    {
        return $this->belongsTo(Medecin::class);
    }

    public function paiement()
    {
        return $this->hasOne(Paiement::class);
    }

    public function justificatif()
    {
        return $this->hasOne(Justificatif::class);
    }

    public function confirmer()
    {
        $this->update([
            'statut' => 'confirme',
            'confirme_at' => now()
        ]);
    }

    public function annuler()
    {
        $this->update([
            'statut' => 'annule',
            'annule_at' => now()
        ]);
    }
}
