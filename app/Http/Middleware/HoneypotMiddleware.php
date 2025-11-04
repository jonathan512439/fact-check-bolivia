<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class HoneypotMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // Solo aplica si el formulario incluye la llave del honeypot
        if ($request->has('hp_key')) {
            // Campo trampa invisible (debe venir vacÃ­o)
            if ($request->has('website')) {
                $val = trim((string) $request->input('website'));
                if ($val !== '') {
                    abort(403, 'Bot detected');
                }
            }
            // Tiempo mÃ­nimo entre render y submit (2s)
            $ts = (int) $request->input('_hp_ts', 0);
            if ($ts > 0 && (time() - $ts) < 2) {
                abort(429, 'Too fast');
            }
        }
        return $next($request);
    }
}