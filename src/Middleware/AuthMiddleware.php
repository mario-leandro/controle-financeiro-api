<?php

namespace Src\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Src\Core\Helper;

class AuthMiddleware
{
    function __construct(
        private Helper $helper
    ) {}

    public function Authenticate()
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        $token = str_starts_with($authHeader, 'Bearer ')
            ? substr($authHeader, 7)
            : ($_COOKIE['access_token'] ?? '');

        if (!$token) {
            $this->helper->Response(false, 'Não autorizado', null, 401);
        }

        try {
            $decoded = JWT::decode($token, new Key($_ENV['CHAVE_JWT'], 'HS256'));
            if (!$decoded) {
                $this->helper->Response(false, 'Não autorizado', null, 401);
            }

            return (array) $decoded;
        } catch (\Exception $e) {
            $this->helper->Response(false, 'Não autorizado', null, 401);
        }
    }

    public function GetUserId(): ?int
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        $token = str_starts_with($authHeader, 'Bearer ')
            ? substr($authHeader, 7)
            : ($_COOKIE['access_token'] ?? '');

        if (!$token) {
            return null;
        }

        try {
            $decoded = JWT::decode($token, new Key($_ENV['CHAVE_JWT'], 'HS256'));
            return $decoded->sub ?? null;
        } catch (\Exception $e) {
            return null;
        }
    }
}