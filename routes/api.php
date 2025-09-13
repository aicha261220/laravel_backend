<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\PatientController;
use App\Http\Controllers\API\MedecinController;
use App\Http\Controllers\API\RendezVousController;
use App\Http\Controllers\API\PaiementController;
use App\Http\Controllers\API\JustificatifController;
use App\Http\Controllers\API\ChatIAController;
use App\Http\Controllers\API\AdminController;
use App\Models\Specialite;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Routes publiques
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Liste des spécialités (public)
Route::get('/specialites', function () {
    return response()->json([
        'success' => true,
        'data' => Specialite::where('active', true)->get()
    ]);
});

// Liste des médecins (public)
Route::get('/medecins', [MedecinController::class, 'index']);
Route::get('/medecins/{id}', [MedecinController::class, 'show']);
Route::get('/medecins/{id}/creneaux', [RendezVousController::class, 'creneauxDisponibles']);

// Routes authentifiées
Route::middleware(['auth:sanctum'])->group(function () {
    // Authentification
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Chat IA
    Route::post('/chat-ia', [ChatIAController::class, 'discuter']);

    // Rendez-vous
    Route::apiResource('rendez-vous', RendezVousController::class);
    Route::post('/rendez-vous/{id}/confirmer', [RendezVousController::class, 'confirmer']);
    Route::post('/rendez-vous/{id}/annuler', [RendezVousController::class, 'annuler']);
    Route::post('/rendez-vous/{id}/terminer', [RendezVousController::class, 'terminer']);

    // Paiements
    Route::post('/paiements', [PaiementController::class, 'creerPaiement']);
    Route::post('/paiements/{id}/confirmer', [PaiementController::class, 'confirmerPaiement']);
    Route::get('/paiements/historique', [PaiementController::class, 'historique']);

    // Justificatifs
    Route::post('/justificatifs/generer/{rendezVousId}', [JustificatifController::class, 'generer']);
    Route::get('/justificatifs/{id}/telecharger', [JustificatifController::class, 'telecharger'])
        ->name('justificatif.telecharger');

    // Routes Patient
    Route::middleware(['role:patient'])->prefix('patient')->group(function () {
        Route::put('/profil', [PatientController::class, 'updateProfil']);
        Route::get('/rendez-vous', [PatientController::class, 'mesRendezVous']);
        Route::get('/statistiques', [PatientController::class, 'statistiques']);
    });

    // Routes Médecin - ROUTES CORRIGÉES
    Route::middleware(['role:medecin'])->prefix('medecin')->group(function () {
        Route::put('/profil', [MedecinController::class, 'updateProfil']);
        Route::put('/disponibilite', [MedecinController::class, 'updateDisponibilite']);
        // NOUVELLE ROUTE pour les horaires de travail
        Route::put('/disponibilites', [MedecinController::class, 'updateDisponibilites']);
        Route::get('/statistiques', [MedecinController::class, 'statistiques']);
    });

    // Routes Admin - COMPLÈTES
    Route::middleware(['role:admin'])->prefix('admin')->group(function () {
        // Dashboard
        Route::get('/dashboard', [AdminController::class, 'dashboard']);

        // Gestion des utilisateurs
        Route::get('/utilisateurs', [AdminController::class, 'utilisateurs']);
        Route::post('/utilisateurs', [AdminController::class, 'creerUtilisateur']);
        Route::put('/utilisateurs/{id}', [AdminController::class, 'modifierUtilisateur']);
        Route::put('/utilisateurs/{id}/statut', [AdminController::class, 'changerStatutUtilisateur']);
        Route::delete('/utilisateurs/{id}', [AdminController::class, 'supprimerUtilisateur']);

        // Gestion des spécialités
        Route::get('/specialites', [AdminController::class, 'specialites']);
        Route::post('/specialites', [AdminController::class, 'creerSpecialite']);
        Route::put('/specialites/{id}', [AdminController::class, 'modifierSpecialite']);
        Route::delete('/specialites/{id}', [AdminController::class, 'supprimerSpecialite']);
    });
});

// Route pour le middleware de rôles
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});
