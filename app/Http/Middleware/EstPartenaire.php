<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EstPartenaire
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $utilisateur = $request->user();
        if (! $utilisateur || ! $utilisateur->est_partenaire) {
             abort(403, 'Accès réservé aux partenaires.');
        }
         return $next($request);

    }
}
