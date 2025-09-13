<?php
// app/Http/Middleware/PatientMiddleware.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PatientMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->role !== 'patient') {
            return response()->json([
                'success' => false,
                'message' => 'Accès réservé aux patients',
            ], 403);
        }

        if (!$user->patient) {
            return response()->json([
                'success' => false,
                'message' => 'Profil patient non trouvé',
            ], 404);
        }

        return $next($request);
    }
}
