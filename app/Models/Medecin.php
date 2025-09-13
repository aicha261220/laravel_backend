<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Medecin extends Model
{
    use HasFactory;

    protected $table = 'medecins';

    protected $fillable = [
        'user_id', 'specialite_id', 'numero_ordre', 'diplomes',
        'experience_annees', 'presentation', 'cabinet_nom', 'cabinet_adresse',
        'horaires_travail', 'duree_consultation', 'prix_consultation',
        'accepte_paiement_ligne', 'disponible'
    ];

    protected $casts = [
        'horaires_travail' => 'array',
        'accepte_paiement_ligne' => 'boolean',
        'disponible' => 'boolean',
        'prix_consultation' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function specialite()
    {
        return $this->belongsTo(Specialite::class);
    }

    public function rendezVous()
    {
        return $this->hasMany(RendezVous::class);
    }

    public function rendezVousConfirmes()
    {
        return $this->hasMany(RendezVous::class)->where('statut', 'confirme');
    }
}
