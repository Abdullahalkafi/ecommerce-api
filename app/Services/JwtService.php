<?php

// app/Services/JwtService.php

namespace App\Services;

use App\Models\User;
use App\Models\RefreshToken;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;
use Carbon\Carbon;

class JwtService
{
    private string $secret;
    private int $accessTokenTtl;
    private int $refreshTokenTtl;

    public function __construct()
    {
        $this->secret = config('jwt.secret');
        $this->accessTokenTtl = config('jwt.ttl', 15); // 15 minutes
        $this->refreshTokenTtl = config('jwt.refresh_ttl', 10080); // 7 days
    }

    /**
     * Generate access token
     * 
     * @param User $user
     * @return string
     */
    public function generateAccessToken(User $user): string
    {
        $payload = [
            'iss' => config('app.url'),
            'sub' => $user->id,
            'email' => $user->email,
            'role' => $user->role,
            'iat' => time(),
            'exp' => time() + ($this->accessTokenTtl * 60),
        ];

        return JWT::encode($payload, $this->secret, 'HS256');
    }

    /**
     * Generate refresh token
     * 
     * @param User $user
     * @return RefreshToken
     */
    public function generateRefreshToken(User $user): RefreshToken
    {
        $token = bin2hex(random_bytes(64));
        $expiresAt = Carbon::now()->addMinutes($this->refreshTokenTtl);

        $refreshToken = RefreshToken::create([
            'user_id' => $user->id,
            'token' => hash('sha256', $token),
            'expires_at' => $expiresAt,
        ]);
        
        // Store the plain token temporarily so it can be returned
        $refreshToken->plain_token = $token;
        
        return $refreshToken;
    }

    /**
     * Verify and decode access token
     * 
     * @param string $token
     * @return object
     * @throws Exception
     */
    public function verifyAccessToken(string $token): object
    {
        try {
            return JWT::decode($token, new Key($this->secret, 'HS256'));
        } catch (Exception $e) {
            throw new Exception('Invalid or expired token: ' . $e->getMessage());
        }
    }

    /**
     * Verify refresh token
     * 
     * @param string $token
     * @return RefreshToken|null
     */
    public function verifyRefreshToken(string $token): ?RefreshToken
    {
        $hashedToken = hash('sha256', $token);
        
        return RefreshToken::where('token', $hashedToken)
            ->where('expires_at', '>', Carbon::now())
            ->first();
    }

    /**
     * Revoke refresh token
     * 
     * @param string $token
     * @return bool
     */
    public function revokeRefreshToken(string $token): bool
    {
        $hashedToken = hash('sha256', $token);
        
        return RefreshToken::where('token', $hashedToken)->delete() > 0;
    }

    /**
     * Revoke all user's refresh tokens
     * 
     * @param User $user
     * @return int
     */
    public function revokeAllUserTokens(User $user): int
    {
        return RefreshToken::where('user_id', $user->id)->delete();
    }
}