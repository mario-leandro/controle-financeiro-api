<?php

namespace Src\Integrations\Pluggy;

use RuntimeException;
use Src\Core\Helper;

class PluggyClient
{
    private ?string $apiKey = null;
    private int $expiresAt = 0;

    public function __construct(
        private string $baseUrl,
        private string $clientId,
        private string $clientSecret,
        private Helper $helper,
    ) {}

    public function Authenticate(): string
    {
        if ($this->apiKey !== null && time() < $this->expiresAt) {
            return $this->apiKey;
        }

        $response = $this->helper->SendRequest(
            $this->baseUrl . '/auth',
            'POST',
            null,
            [
                'clientId' => $this->clientId,
                'clientSecret' => $this->clientSecret
            ]
        );

        $this->apiKey = $response['apiKey'] ?? throw new RuntimeException('API Key não retornada pela Pluggy. Verifique suas credenciais.');
        $this->expiresAt = time() + 7140;

        return $this->apiKey;
    }

    public function ConnectToken(int $userId): string
    {
        $response = $this->helper->SendRequest(
            $this->baseUrl . '/connect_token',
            'POST',
            [
                'X-API-KEY: ' . $this->Authenticate()
            ],
            [
                'options' => [
                    'clientUserId' => (string) $userId,
                    'avoidDuplicates' => true
                ]
            ]
        );

        return $response['accessToken'] ?? throw new RuntimeException('Connect Token não retornado.');
    }
}
