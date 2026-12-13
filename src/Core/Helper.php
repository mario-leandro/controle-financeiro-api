<?php

namespace Src\Core;

class Helper 
{
    public function Request(): array
    {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }

    public function Response(bool $success, string $message, ?array $data = null, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        $response = [
            "success" => $success,
            "message" => $message,
        ];

        if ($data !== null) {
            $response["data"] = $data;
        }

        echo json_encode($response);
        exit;
    }
}