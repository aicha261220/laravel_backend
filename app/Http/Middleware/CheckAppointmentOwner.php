<?php
// app/Http/Middleware/CheckAppointmentOwner.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\RendezVous;

class CheckAppointmentOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $rendezVousId = $request->route('rendezVous') ?? $request->route('id');

        if (!$rendezVousId) {
            return response()->json([
                'success' => false,
                'message' => 'ID du rendez-vous manquant',
            ], 400);
        }

        $rendezVous = RendezVous::find($rendezVousId);

        if (!$rendezVous) {
            return response()->json([
                'success' => false,
                'message' => 'Rendez-vous non trouvé',
            ], 404);
        }

        // Vérifier les autorisations selon le rôle
        $authorized = false;

        switch ($user->role) {
            case 'patient':
                $authorized = $rendezVous->patient_id === $user->patient->id;
                break;

            case 'medecin':
                $authorized = $rendezVous->medecin_id === $user->medecin->id;
                break;

            case 'admin':
                $authorized = true; // Les admins ont accès à tous les RDV
                break;
        }

        if (!$authorized) {
            return response()->json([
                'success' => false,
                'message' => 'Vous n\'avez pas accès à ce rendez-vous',
            ], 403);
        }

        return $next($request);
    }
}
