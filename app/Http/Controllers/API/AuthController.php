<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Models\Patient;
use App\Models\Medecin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        try {
            $user = User::create([
                'nom' => $request->nom,
                'prenom' => $request->prenom,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'telephone' => $request->telephone,
                'adresse' => $request->adresse,
                'role' => $request->role ?? 'patient',
                'email_verified_at' => now() // Auto-vérifier pour les tests
            ]);

            // Créer le profil spécifique selon le rôle
            if ($user->role === 'patient') {
                Patient::create([
                    'user_id' => $user->id,
                    'date_naissance' => $request->date_naissance,
                    'sexe' => $request->sexe
                ]);
            } elseif ($user->role === 'medecin') {
                Medecin::create([
                    'user_id' => $user->id,
                    'specialite_id' => $request->specialite_id,
                    'numero_ordre' => $request->numero_ordre,
                    'prix_consultation' => $request->prix_consultation ?? 25000
                ]);
            }

            // Recharger l'utilisateur avec ses relations
            $user = User::with(['patient', 'medecin.specialite'])->find($user->id);
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Inscription réussie',
                'user' => $user,
                'token' => $token
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'inscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function login(LoginRequest $request)
    {
        try {
            $credentials = $request->only('email', 'password');

            if (!Auth::attempt($credentials)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email ou mot de passe incorrect'
                ], 401);
            }

            $user = Auth::user();

            // Vérifier le statut de l'utilisateur
            if ($user->statut !== 'actif') {
                return response()->json([
                    'success' => false,
                    'message' => 'Votre compte n\'est pas actif. Contactez l\'administration.'
                ], 403);
            }

            // Charger les relations selon le rôle
            $userWithRelations = User::with([
                'patient',
                'medecin.specialite'
            ])->find($user->id);

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Connexion réussie',
                'user' => $userWithRelations,
                'token' => $token
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la connexion',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'success' => true,
                'message' => 'Déconnexion réussie'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la déconnexion'
            ], 500);
        }
    }

    public function me(Request $request)
    {
        try {
            $user = $request->user();

            $userWithRelations = User::with([
                'patient',
                'medecin.specialite'
            ])->find($user->id);

            return response()->json([
                'success' => true,
                'user' => $userWithRelations
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du profil'
            ], 500);
        }
    }
}
