<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaiementRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user() && $this->user()->isPatient();
    }

    public function rules()
    {
        return [
            'rendez_vous_id' => 'required|exists:rendez_vous,id',
            'methode' => 'required|in:stripe,especes,carte,cheque'
        ];
    }

    public function messages()
    {
        return [
            'rendez_vous_id.required' => 'L\'ID du rendez-vous est obligatoire',
            'rendez_vous_id.exists' => 'Le rendez-vous n\'existe pas',
            'methode.required' => 'La méthode de paiement est obligatoire',
            'methode.in' => 'Méthode de paiement non supportée'
        ];
    }
}
