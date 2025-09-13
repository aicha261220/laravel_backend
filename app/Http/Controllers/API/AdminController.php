<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Patient;
use App\Models\Medecin;
use App\Models\RendezVous;
use App\Models\Paiement;
use App\Models\Specialite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!$request->user() || !$request->user()->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès réservé aux administrateurs'
                ], 403);
            }
            return $next($request);
        });
    }

    public function dashboard()
    {
        try {
            $stats = [
                'utilisateurs' => [
                    'total' => User::count(),
                    'patients' => User::where('role', 'patient')->count(),
                    'medecins' => User::where('role', 'medecin')->count(),
                    'nouveaux_ce_mois' => User::whereMonth('created_at', now()->month)->count()
                ],
                'rendez_vous' => [
                    'total' => RendezVous::count(),
                    'ce_mois' => RendezVous::whereMonth('date_heure', now()->month)->count(),
                    'confirmes' => RendezVous::where('statut', 'confirme')->count(),
                    'annules' => RendezVous::where('statut', 'annule')->count()
                ],
                'paiements' => [
                    'total_revenus' => Paiement::where('statut', 'reussi')->sum('montant') ?? 0,
                    'revenus_ce_mois' => Paiement::where('statut', 'reussi')
                            ->whereMonth('created_at', now()->month)->sum('montant') ?? 0,
                    'paiements_en_ligne' => Paiement::where('methode', 'stripe')
                        ->where('statut', 'reussi')->count()
                ],
                'specialites_populaires' => Specialite::withCount(['medecins'])
                    ->orderBy('medecins_count', 'desc')
                    ->take(5)
                    ->get()
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur dashboard admin: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement du dashboard'
            ], 500);
        }
    }

    // ==================== GESTION UTILISATEURS ====================

    public function utilisateurs(Request $request)
    {
        try {
            $query = User::with(['patient', 'medecin.specialite']);

            // Filtres
            if ($request->has('role') && !empty($request->role)) {
                $query->where('role', $request->role);
            }

            if ($request->has('statut') && !empty($request->statut)) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('nom', 'ILIKE', "%{$search}%")
                        ->orWhere('prenom', 'ILIKE', "%{$search}%")
                        ->orWhere('email', 'ILIKE', "%{$search}%");
                });
            }

            $utilisateurs = $query->orderBy('created_at', 'desc')->paginate(15);

            return response()->json([
                'success' => true,
                'data' => $utilisateurs
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur chargement utilisateurs: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des utilisateurs'
            ], 500);
        }
    }

    public function creerUtilisateur(Request $request)
    {
        try {
            $validated = $request->validate([
                'nom' => 'required|string|max:255',
                'prenom' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => 'required|string|min:6',
                'telephone' => 'nullable|string|max:20',
                'adresse' => 'nullable|string',
                'role' => 'required|in:patient,medecin,admin',

                // Champs spécifiques patient
                'date_naissance' => 'nullable|date|required_if:role,patient',
                'sexe' => 'nullable|in:M,F|required_if:role,patient',
                'profession' => 'nullable|string|max:255',
                'mutuelle' => 'nullable|string|max:255',

                // Champs spécifiques médecin
                'specialite_id' => 'nullable|exists:specialites,id|required_if:role,medecin',
                'numero_ordre' => 'nullable|string|max:50|required_if:role,medecin|unique:medecins',
                'experience_annees' => 'nullable|integer|min:0',
                'prix_consultation' => 'nullable|numeric|min:0',
                'cabinet_nom' => 'nullable|string|max:255',
                'cabinet_adresse' => 'nullable|string',
            ]);

            DB::beginTransaction();

            // Créer l'utilisateur
            $user = User::create([
                'nom' => $validated['nom'],
                'prenom' => $validated['prenom'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'telephone' => $validated['telephone'] ?? null,
                'adresse' => $validated['adresse'] ?? null,
                'role' => $validated['role'],
                'statut' => 'actif',
                'email_verified_at' => now()
            ]);

            // Créer le profil spécifique selon le rôle
            if ($validated['role'] === 'patient') {
                Patient::create([
                    'user_id' => $user->id,
                    'date_naissance' => $validated['date_naissance'] ?? null,
                    'sexe' => $validated['sexe'] ?? null,
                    'profession' => $validated['profession'] ?? null,
                    'mutuelle' => $validated['mutuelle'] ?? null,
                ]);
            } elseif ($validated['role'] === 'medecin') {
                Medecin::create([
                    'user_id' => $user->id,
                    'specialite_id' => $validated['specialite_id'],
                    'numero_ordre' => $validated['numero_ordre'],
                    'experience_annees' => $validated['experience_annees'] ?? 0,
                    'prix_consultation' => $validated['prix_consultation'] ?? 25000,
                    'cabinet_nom' => $validated['cabinet_nom'] ?? null,
                    'cabinet_adresse' => $validated['cabinet_adresse'] ?? null,
                    'duree_consultation' => 30,
                    'accepte_paiement_ligne' => true,
                    'disponible' => true,
                ]);
            }

            DB::commit();

            // Recharger avec les relations
            $user->load(['patient', 'medecin.specialite']);

            return response()->json([
                'success' => true,
                'message' => 'Utilisateur créé avec succès',
                'data' => $user
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur création utilisateur: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création de l\'utilisateur'
            ], 500);
        }
    }

    public function modifierUtilisateur(Request $request, $id)
    {
        try {
            $user = User::with(['patient', 'medecin'])->findOrFail($id);

            $validated = $request->validate([
                'nom' => 'sometimes|string|max:255',
                'prenom' => 'sometimes|string|max:255',
                'email' => [
                    'sometimes',
                    'string',
                    'email',
                    'max:255',
                    Rule::unique('users')->ignore($user->id)
                ],
                'telephone' => 'nullable|string|max:20',
                'adresse' => 'nullable|string',
                'statut' => 'sometimes|in:actif,inactif,suspendu',

                // Champs mot de passe (optionnel)
                'password' => 'nullable|string|min:6',

                // Champs spécifiques selon le rôle
                'date_naissance' => 'nullable|date',
                'sexe' => 'nullable|in:M,F',
                'profession' => 'nullable|string|max:255',
                'mutuelle' => 'nullable|string|max:255',
                'specialite_id' => 'nullable|exists:specialites,id',
                'numero_ordre' => [
                    'nullable',
                    'string',
                    'max:50',
                    Rule::unique('medecins')->ignore($user->medecin?->id)
                ],
                'experience_annees' => 'nullable|integer|min:0',
                'prix_consultation' => 'nullable|numeric|min:0',
                'cabinet_nom' => 'nullable|string|max:255',
                'cabinet_adresse' => 'nullable|string',
                'disponible' => 'nullable|boolean',
            ]);

            DB::beginTransaction();

            // Mettre à jour l'utilisateur
            $userFields = collect($validated)->only([
                'nom', 'prenom', 'email', 'telephone', 'adresse', 'statut'
            ])->filter()->toArray();

            if (isset($validated['password'])) {
                $userFields['password'] = Hash::make($validated['password']);
            }

            $user->update($userFields);

            // Mettre à jour le profil spécifique
            if ($user->role === 'patient' && $user->patient) {
                $patientFields = collect($validated)->only([
                    'date_naissance', 'sexe', 'profession', 'mutuelle'
                ])->filter()->toArray();

                if (!empty($patientFields)) {
                    $user->patient->update($patientFields);
                }
            } elseif ($user->role === 'medecin' && $user->medecin) {
                $medecinFields = collect($validated)->only([
                    'specialite_id', 'numero_ordre', 'experience_annees',
                    'prix_consultation', 'cabinet_nom', 'cabinet_adresse', 'disponible'
                ])->filter()->toArray();

                if (!empty($medecinFields)) {
                    $user->medecin->update($medecinFields);
                }
            }

            DB::commit();

            $user->refresh();
            $user->load(['patient', 'medecin.specialite']);

            return response()->json([
                'success' => true,
                'message' => 'Utilisateur mis à jour avec succès',
                'data' => $user
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur modification utilisateur: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification'
            ], 500);
        }
    }

    public function changerStatutUtilisateur(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);

            $validated = $request->validate([
                'statut' => 'required|in:actif,inactif,suspendu'
            ]);

            $user->update(['statut' => $validated['statut']]);

            return response()->json([
                'success' => true,
                'message' => "Statut utilisateur mis à jour : {$validated['statut']}",
                'data' => $user
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur changement statut: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du changement de statut'
            ], 500);
        }
    }

    public function supprimerUtilisateur($id)
    {
        try {
            $user = User::findOrFail($id);

            // Vérifier s'il a des RDV futurs
            $rdvFuturs = RendezVous::where(function($query) use ($user) {
                if ($user->role === 'patient') {
                    $query->where('patient_id', $user->patient?->id);
                } elseif ($user->role === 'medecin') {
                    $query->where('medecin_id', $user->medecin?->id);
                }
            })
                ->where('date_heure', '>', now())
                ->where('statut', '!=', 'annule')
                ->count();

            if ($rdvFuturs > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de supprimer : l\'utilisateur a des rendez-vous futurs'
                ], 400);
            }

            $user->delete();

            return response()->json([
                'success' => true,
                'message' => 'Utilisateur supprimé avec succès'
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur suppression utilisateur: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression'
            ], 500);
        }
    }

    // ==================== GESTION SPÉCIALITÉS ====================

    public function specialites()
    {
        try {
            $specialites = Specialite::withCount('medecins')
                ->orderBy('nom')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $specialites
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur chargement spécialités: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement'
            ], 500);
        }
    }

    public function creerSpecialite(Request $request)
    {
        try {
            $validated = $request->validate([
                'nom' => 'required|string|max:255|unique:specialites',
                'description' => 'nullable|string',
                'icone' => 'nullable|string|max:100',
                'prix_consultation' => 'required|numeric|min:0',
                'active' => 'boolean'
            ]);

            $specialite = Specialite::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Spécialité créée avec succès',
                'data' => $specialite
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Erreur création spécialité: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création'
            ], 500);
        }
    }

    public function modifierSpecialite(Request $request, $id)
    {
        try {
            $specialite = Specialite::findOrFail($id);

            $validated = $request->validate([
                'nom' => [
                    'sometimes',
                    'string',
                    'max:255',
                    Rule::unique('specialites')->ignore($specialite->id)
                ],
                'description' => 'nullable|string',
                'icone' => 'nullable|string|max:100',
                'prix_consultation' => 'sometimes|numeric|min:0',
                'active' => 'sometimes|boolean'
            ]);

            $specialite->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Spécialité mise à jour avec succès',
                'data' => $specialite->fresh()
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Erreur modification spécialité: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification'
            ], 500);
        }
    }

    public function supprimerSpecialite($id)
    {
        try {
            $specialite = Specialite::findOrFail($id);

            // Vérifier s'il y a des médecins avec cette spécialité
            $medecinCount = $specialite->medecins()->count();

            if ($medecinCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Impossible de supprimer : {$medecinCount} médecin(s) utilise(nt) cette spécialité"
                ], 400);
            }

            $specialite->delete();

            return response()->json([
                'success' => true,
                'message' => 'Spécialité supprimée avec succès'
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur suppression spécialité: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression'
            ], 500);
        }
    }
}
