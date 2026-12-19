<?php

namespace Src\Services;

use InvalidArgumentException;
use Src\Repositories\BankAccountRepository;
use Src\Repositories\CategoryRepository;

class FinanceService
{
    public function __construct(
        private BankAccountRepository $accounts,
        private CategoryRepository $categories,
        private TransactionService $transactions
    ) {}

    public function execute(int $userId, array $request): array
    {
        $data = $request['data'] ?? [];

        if (!is_array($data)) {
            throw new InvalidArgumentException('Os dados enviados são inválidos.');
        }

        $type = $request['type'] ?? '';
        $action = $request['action'] ?? '';

        if ($type === 'accounts' && $action === 'list') {
            return $this->accounts->findByUserId($userId);
        }

        if ($type === 'accounts' && $action === 'create') {
            return $this->accounts->createForUser($userId, $data);
        }

        if ($type === 'categories' && $action === 'list') {
            return $this->categories->findByUserId($userId, (string) ($data['tipo'] ?? ''));
        }

        if ($type === 'categories' && $action === 'create') {
            return $this->categories->createForUser($userId, $data);
        }

        if ($type === 'transactions' && $action === 'list') {
            return $this->transactions->findByUserId($userId);
        }

        if ($type === 'transactions' && $action === 'create') {
            return $this->transactions->create($userId, $data);
        }

        throw new InvalidArgumentException('Operação financeira não suportada.');
    }
}
