<?php

namespace App\Libraries;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtService
{
    public function generate(array $payload): string
    {
        $key    = env('JWT_SECRET');
        $ahora  = time();
        $expira = $ahora + (int) env('JWT_EXPIRE', 3600);

        $tokenPayload = [
            'iat'  => $ahora,
            'exp'  => $expira,
            'data' => $payload
        ];

        return JWT::encode($tokenPayload, $key, 'HS256');
    }

    public function validate(string $token)
    {
        $key = env('JWT_SECRET');
        try {
            $decoded = JWT::decode($token, new Key($key, 'HS256'));
            return (array) $decoded->data;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getBearerToken(): ?string
    {
        $request    = \Config\Services::request();
        $authHeader = $request->getHeaderLine('Authorization');

        if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            return $matches[1];
        }
        return null;
    }
}
