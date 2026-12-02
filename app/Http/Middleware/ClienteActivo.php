<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ClienteActivo
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()->activo, 403, 'Tu cuenta está desactivada.');
        return $next($request);
    }
}
