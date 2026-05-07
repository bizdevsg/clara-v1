<?php

namespace App\Http\Middleware;

use App\Models\ExtensionToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureExtensionTokenIsValid
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextToken = $request->bearerToken() ?: $request->header('X-Extension-Token');

        if (! is_string($plainTextToken) || $plainTextToken === '') {
            return response()->json([
                'success' => false,
                'message' => 'Missing extension token.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $token = ExtensionToken::query()
            ->active()
            ->where('token', hash('sha256', $plainTextToken))
            ->first();

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid extension token.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $request->attributes->set('extensionToken', $token);

        return $next($request);
    }
}
