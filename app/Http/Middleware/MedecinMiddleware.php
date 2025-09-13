<?php
// app/Http/Middleware/MedecinMiddleware.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MedecinMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->role !== 'medecin') {
            return response()->json([
                'success' => false,
                'message' => 'Accès réservé aux médecins',
            ], 403);
        }

        if (!$user->medecin) {
            return response()->json([
                'success' => false,
                'message' => 'Profil médecin non trouvé',
            ], 404);
        }

        if (!$user->medecin->valide_par_admin) {
            return response()->json([
                'success' => false,
                'message' => 'Votre compte médecin n\'est pas encore validé par l\'administration',
            ], 403);
        }

        return $next($request);
    }
}
