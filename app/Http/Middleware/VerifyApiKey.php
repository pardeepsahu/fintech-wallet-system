<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyApiKey
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $request->header('X-API-KEY');

        if (empty($apiKey) || $apiKey !== config('services.api_security.key')) 
        {
            return response()->json([
                'success' => false,
                'message' => 'Invalid API Key.',
            ], 401);
        }

        return $next($request);
    }
}
