<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EscapeHtmlMiddleware
{
    /**
     * Handle an incoming request.
     */
   public function handle($request, Closure $next)
    {
        $request->merge(array_map(function ($value) {
            if (is_string($value)) {
                return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
            return $value;
        }, $request->all()));

        return $next($request);
    }
}
