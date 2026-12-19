<?php

namespace Src\Controllers;

use Src\Services\AuthService;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Src\Core\Helper;
use Src\Middleware\AuthMiddleware;
use InvalidArgumentException;

class AuthController
{
    function __construct(
        private AuthService $authService,
        private AuthMiddleware $authMiddleware,
        private Helper $helper,
    ) {
        $this->authService = $authService;
        $this->authMiddleware = $authMiddleware;
        $this->helper = $helper;
    }

    public function register(): void
    {
        $data = $this->helper->Request();

        if (
            empty($data['name']) ||
            empty($data['email']) ||
            empty($data['password'])
        ) {
            $this->helper->Response(
                false,
                'Campos obrigatórios',
                null,
                422
            );
            return;
        }

        try {
            $this->authService->create(
                $data['name'],
                $data['email'],
                $data['password']
            );
        } catch (InvalidArgumentException $exception) {
            $this->helper->Response(
                false,
                $exception->getMessage(),
                null,
                422
            );
            return;
        }

        $this->helper->Response(
            true,
            'Usuário criado com sucesso',
            null,
            201
        );
    }

    public function login(): void
    {
        $data = $this->helper->Request();

        if (empty($data['email']) || empty($data['password'])) {
            $this->helper->Response(
                false,
                'Email e senha são obrigatórios',
                null,
                422
            );
            return;
        }

        $user = $this->authService->findByEmail($data['email']);

        if (empty($user['email'])) {
            $this->helper->Response(
                false,
                'Email não cadastrado',
                null,
                404
            );

            return;
        }

        if (!password_verify($data['password'], $user['password'])) {
            $this->helper->Response(
                false,
                'Senha incorreta',
                null,
                404
            );

            return;
        }

        $payload = [
            'sub' => $user['id'],
            'email' => $user['email'],
            'exp' => time() + 60 * 15,
            'type' => 'access'
        ];

        $token = JWT::encode($payload, $_ENV['CHAVE_JWT'], 'HS256');
        $refreshToken = JWT::encode([
            'sub' => $user['id'],
            'email' => $user['email'],
            'exp' => time() + (60 * 60 * 24 * 7),
            'type' => 'refresh'
        ], $_ENV['CHAVE_JWT'], 'HS256');

        $this->setAuthCookie('access_token', $token, time() + (60 * 15));
        $this->setAuthCookie('refresh_token', $refreshToken, time() + (60 * 60 * 24 * 7));
        
        $this->helper->Response(
            true,
            'Login efetuado com sucesso',
            [
                'id' => (int) $user['id'],
                'nome' => $user['name'],
                'email' => $user['email']
            ],
            200
        );
    }

    public function me(): void
    {
        $payload = $this->authMiddleware->Authenticate();
        $user = $this->authService->findById((int) $payload['sub']);

        if (!$user) {
            $this->helper->Response(false, 'Usuário não encontrado', null, 401);
            return;
        }

        $this->helper->Response(
            true,
            'Dados do usuário',
            [
                'id' => (int) $user['id'],
                'nome' => $user['name'],
                'email' => $user['email']
            ],
            200
        );
    }

    public function refresh(): void
    {
        $refreshToken = $_COOKIE['refresh_token'] ?? '';

        if (!$refreshToken) {
            $this->helper->Response(false, 'Sessão expirada', null, 401);
            return;
        }

        try {
            $payload = (array) JWT::decode(
                $refreshToken,
                new Key($_ENV['CHAVE_JWT'], 'HS256')
            );
        } catch (\Throwable) {
            $this->helper->Response(false, 'Sessão expirada', null, 401);
            return;
        }

        if (($payload['type'] ?? null) !== 'refresh') {
            $this->helper->Response(false, 'Sessão expirada', null, 401);
            return;
        }

        $user = $this->authService->findById((int) $payload['sub']);

        if (!$user) {
            $this->helper->Response(false, 'Usuário não encontrado', null, 401);
            return;
        }

        $accessToken = JWT::encode([
            'sub' => $user['id'],
            'email' => $user['email'],
            'exp' => time() + (60 * 15),
            'type' => 'access'
        ], $_ENV['CHAVE_JWT'], 'HS256');

        $this->setAuthCookie('access_token', $accessToken, time() + (60 * 15));
        $this->helper->Response(true, 'Sessão renovada', null, 200);
    }

    public function updateProfile(): void
    {
        $payload = $this->authMiddleware->Authenticate();
        $request = $this->helper->Request();
        $data = $request['data'] ?? $request;
        $name = trim((string) ($data['nome'] ?? $data['name'] ?? ''));

        if ($name === '') {
            $this->helper->Response(false, 'O nome é obrigatório.', null, 422);
            return;
        }

        try {
            $user = $this->authService->updateName((int) $payload['sub'], $name);
        } catch (InvalidArgumentException $exception) {
            $this->helper->Response(false, $exception->getMessage(), null, 422);
            return;
        }

        if (!$user) {
            $this->helper->Response(false, 'Usuário não encontrado.', null, 404);
            return;
        }

        $this->helper->Response(
            true,
            'Perfil atualizado com sucesso.',
            [
                'id' => (int) $user['id'],
                'nome' => $user['name'],
                'email' => $user['email']
            ],
            200
        );
    }

    public function logout(): void
    {
        $this->setAuthCookie('access_token', '', time() - 3600);
        $this->setAuthCookie('refresh_token', '', time() - 3600);

        $this->helper->Response(
            true,
            'Logout efetuado com sucesso',
            null,
            200
        );
    }

    private function setAuthCookie(string $name, string $value, int $expires): void
    {
        $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        setcookie($name, $value, [
            'expires' => $expires,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
}
