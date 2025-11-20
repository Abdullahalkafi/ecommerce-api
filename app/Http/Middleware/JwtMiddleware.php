<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\JwtService;
use App\Models\User;
use Exception;

class JwtMiddleware
{
    public function __construct(
        private JwtService $jwtService
    ) {}

    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json(['message' => 'Token not provided'], 401);
        }

        try {
            $payload = $this->jwtService->verifyAccessToken($token);
            
            $user = User::find($payload->sub);
            
            if (!$user) {
                return response()->json(['message' => 'User not found'], 401);
            }

            // Attach user to request
            $request->merge(['auth_user' => $user]);
            auth()->setUser($user);

            return $next($request);

        } catch (Exception $e) {
            return response()->json(['message' => 'Invalid token', 'error' => $e->getMessage()], 401);
        }
    }
}
