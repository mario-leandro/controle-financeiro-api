<?php

namespace Src\Integrations\Pluggy;

use RuntimeException;

class PluggyClient
{
    private ?string $apiKey = null;
    private int $expiresAt = 0;

    public function __construct(
        private string $baseUrl,
        private string $clientId,
        private string $clientSecret
    ) {}

    public function Authenticate(): string
    {
        if (
            $this->apiKey !== null &&
            time() < $this->expiresAt
        ) {
            return $this->apiKey;
        }

        $response = $this->request(
            'POST',
            '/auth',
            [
                'clientId' => $this->clientId,
                'clientSecret' => $this->clientSecret
            ],
            false
        );

        $this->apiKey = $response['apiKey']
            ?? throw new RuntimeException(
                'API Key não retornada pela Pluggy.'
            );

        $this->expiresAt = time() + 7140;

        return $this->apiKey;
    }

    private function Request(
        string $method,
        string $endpoint,
        ?array $data = null,
        bool $authenticated = true
    ): array {
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];

        if ($authenticated) {
            $headers[] = 'X-API-KEY: ' .
                $this->Authenticate();
        }

        $curl = curl_init(
            rtrim($this->baseUrl, '/') . $endpoint
        );

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30
        ]);

        if ($data !== null) {
            curl_setopt(
                $curl,
                CURLOPT_POSTFIELDS,
                json_encode($data, JSON_THROW_ON_ERROR)
            );
        }

        $response = curl_exec($curl);

        $statusCode = curl_getinfo(
            $curl,
            CURLINFO_HTTP_CODE
        );

        $error = curl_error($curl);

        curl_close($curl);

        if ($response === false) {
            throw new RuntimeException(
                'Erro na comunicação com a Pluggy: ' .
                    $error
            );
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException(
                "Erro na API Pluggy: HTTP $statusCode"
            );
        }

        return json_decode(
            $response,
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    public function ConnectToken(int $userId): string
    {
        $response = $this->Request(
            'POST',
            '/connect_token',
            [
                'options' => [
                    'clientUserId' => (string) $userId,
                    'avoidDuplicates' => true
                ]
            ]
        );

        return $response['accessToken']
            ?? throw new RuntimeException(
                'Connect Token não retornado.'
            );
    }
}
