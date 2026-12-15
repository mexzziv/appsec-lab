<?php

namespace App\Http\Middleware;

use App\Lab\Lab;
use App\Models\Tenant;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Token con formato "{tenant}::{secreto}".
 *
 * V1 (vulnerable):
 *  - un token SIN prefijo autentica al usuario pero no fija tenant -> TenantScope no filtra;
 *  - un token con prefijo de OTRO tenant se acepta sin comprobar que el usuario pertenezca a él.
 */
class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        Lab::setTenant(null); // nunca heredar contexto de una petición anterior

        $raw = (string) $request->bearerToken();
        if ($raw === '') {
            return response()->json(['error' => 'unauthenticated'], 401);
        }

        [$slug, $secret] = str_contains($raw, '::') ? explode('::', $raw, 2) : [null, $raw];

        $user = User::where('api_token_hash', hash('sha256', $secret))->first();
        if (! $user) {
            return response()->json(['error' => 'unauthenticated'], 401);
        }

        $tenant = $slug ? Tenant::where('slug', $slug)->first() : null;

        if (Lab::fixed()) {
            // Corrección: tenant obligatorio y el usuario debe pertenecer a él. Falla cerrado.
            if (! $tenant || $tenant->id !== $user->tenant_id) {
                return response()->json(['error' => 'forbidden'], 403);
            }
        }

        Lab::setTenant($tenant);
        Auth::setUser($user);

        return $next($request);
    }
}
