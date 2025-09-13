<?php
// app/Http/Middleware/ChatIARateLimitMiddleware.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Cache;

class ChatIARateLimitMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $ip = $request->ip();

        // Clé de limitation basée sur l'utilisateur ou l'IP
        $key = $user ? 'chat_ia_user_' . $user->id : 'chat_ia_ip_' . $ip;

        // Limites configurables
        $maxAttempts = config('services.medical_platform.chat_ia.rate_limit', 60); // par heure
        $decayMinutes = 60; // 1 heure

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = RateLimiter::availableIn($key);

            return response()->json([
                'success' => false,
                'message' => 'Trop de requêtes au chat IA. Veuillez réessayer plus tard.',
                'retry_after_seconds' => $retryAfter,
                'retry_after_minutes' => ceil($retryAfter / 60),
            ], 429);
        }

        RateLimiter::hit($key, $decayMinutes * 60);

        $response = $next($request);

        // Ajouter des headers informatifs
        $response->headers->set('X-RateLimit-Limit', $maxAttempts);
        $response->headers->set('X-RateLimit-Remaining', $maxAttempts - RateLimiter::attempts($key));
        $response->headers->set('X-RateLimit-Reset', now()->addMinutes($decayMinutes)->timestamp);

        return $response;
    }
}
