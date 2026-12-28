<?php

namespace Src\Core;

class Helper 
{
    public function Request(): array
    {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }

    public function Response(bool $success, ?string $message = null, $data = null, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        $response = [
            "success" => $success,
        ];

        if ($message !== null) {
            $response["message"] = $message;
        }

        if ($data !== null) {
            $response["data"] = $data;
        }

        echo json_encode($response);
    }

    public function SendRequest($url, $method = 'GET', $headers = [], $body = null): void
    {
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30
        ]);

        if (!empty($headers)) {
            curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        }

        if ($body !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        
        if ($response === false) {
            throw new \RuntimeException(
                'Erro na comunicação com a URL: ' . $error
            );
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new \RuntimeException(
                "Erro na API Pluggy: HTTP $httpCode - Erro: " . $error
            );
        }

        $this->Response(true, null, $response, $httpCode);
    }

    public function LogMsg(string $message, string $type = 'geral'): void
    {
        $logs_path = __DIR__ . '/../../storage/logs/';
        file_put_contents($logs_path . 'log_' . date('Y-m-d') . '_' . $type . '.txt', date('Y-m-d H:i:s') . ' - ' . $message . PHP_EOL, FILE_APPEND);
    }
}