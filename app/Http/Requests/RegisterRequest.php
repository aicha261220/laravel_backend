<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'telephone' => 'nullable|string|max:20',
            'adresse' => 'nullable|string',
            'role' => 'nullable|in:patient,medecin',

            // Champs spécifiques au patient
            'date_naissance' => 'nullable|date|before:today',
            'sexe' => 'nullable|in:M,F',

            // Champs spécifiques au médecin
            'specialite_id' => 'required_if:role,medecin|exists:specialites,id',
            'numero_ordre' => 'required_if:role,medecin|string|unique:medecins,numero_ordre',
            'prix_consultation' => 'nullable|numeric|min:0'
        ];
    }

    public function messages()
    {
        return [
            'nom.required' => 'Le nom est obligatoire',
            'prenom.required' => 'Le prénom est obligatoire',
            'email.required' => 'L\'email est obligatoire',
            'email.unique' => 'Cet email est déjà utilisé',
            'password.required' => 'Le mot de passe est obligatoire',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas',
            'specialite_id.required_if' => 'La spécialité est obligatoire pour les médecins',
            'numero_ordre.required_if' => 'Le numéro d\'ordre est obligatoire pour les médecins',
            'numero_ordre.unique' => 'Ce numéro d\'ordre est déjà utilisé'
        ];
    }
}
