<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Carbon\Carbon;

class RendezVousRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user() && $this->user()->isPatient();
    }

    public function rules()
    {
        return [
            'medecin_id' => 'required|exists:medecins,id',
            'date_heure' => 'required|date|after:now',
            'motif' => 'nullable|string|max:500',
            'type_paiement' => 'required|in:en_ligne,au_cabinet'
        ];
    }

    public function messages()
    {
        return [
            'medecin_id.required' => 'Vous devez sélectionner un médecin',
            'medecin_id.exists' => 'Le médecin sélectionné n\'existe pas',
            'date_heure.required' => 'La date et l\'heure sont obligatoires',
            'date_heure.after' => 'Le rendez-vous doit être programmé dans le futur',
            'type_paiement.required' => 'Vous devez choisir un mode de paiement',
            'type_paiement.in' => 'Mode de paiement invalide'
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $dateHeure = Carbon::parse($this->date_heure);

            // Vérifier que c'est un jour ouvrable (optionnel)
            if ($dateHeure->isWeekend()) {
                $validator->errors()->add('date_heure', 'Les rendez-vous ne sont pas disponibles le weekend');
            }

            // Vérifier les heures d'ouverture (9h-17h)
            if ($dateHeure->hour < 9 || $dateHeure->hour >= 17) {
                $validator->errors()->add('date_heure', 'Les rendez-vous sont disponibles de 9h à 17h');
            }
        });
    }
}
