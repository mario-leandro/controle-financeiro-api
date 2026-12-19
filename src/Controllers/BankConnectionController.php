<?php

namespace Src\Controllers;

use Src\Services\BankConnectionService;
use Src\Middleware\AuthMiddleware;
use Src\Core\Helper;

class BankConnectionController
{
    public function __construct(
        private BankConnectionService $bankService,
        private AuthMiddleware $authMiddleware,
        private Helper $helper
    ) {}

    public function CreateConnectToken(): void
    {
        $payload = $this->authMiddleware->Authenticate();

        $userId = (int) $payload['sub'];

        try {
            $token = $this->bankService->GetConnectToken($userId);

            $this->helper->Response(
                true,
                'Connect Token gerado com sucesso',
                ['accessToken' => $token],
                200
            );
        } catch (\Exception $e) {
            $this->helper->Response(
                false,
                'Erro ao gerar Connect Token',
                null,
                502
            );
        }
    }
}
