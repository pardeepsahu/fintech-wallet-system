<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIdempotencyKey
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->header('Idempotency-Key')) {
            return response()->json([
                'message' => 'Idempotency-Key header is required.'
            ], 422);
        }

        return $next($request);
    }
}
