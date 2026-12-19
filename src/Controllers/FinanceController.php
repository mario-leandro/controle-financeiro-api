<?php

namespace Src\Controllers;

use InvalidArgumentException;
use PDOException;
use Src\Core\Helper;
use Src\Middleware\AuthMiddleware;
use Src\Services\FinanceService;

class FinanceController
{
    public function __construct(
        private FinanceService $financeService,
        private AuthMiddleware $authMiddleware,
        private Helper $helper
    ) {}

    public function handle(): void
    {
        $payload = $this->authMiddleware->Authenticate();

        try {
            $data = $this->financeService->execute(
                (int) $payload['sub'],
                $this->helper->Request()
            );
        } catch (InvalidArgumentException $exception) {
            $this->helper->Response(false, $exception->getMessage(), null, 422);
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->helper->Response(false, 'Não foi possível salvar ou consultar os dados financeiros.', null, 500);
            return;
        }

        $this->helper->Response(true, 'Operação realizada com sucesso', $data, 200);
    }
}
