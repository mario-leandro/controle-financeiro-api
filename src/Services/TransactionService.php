<?php

namespace Src\Services;

use DateTimeImmutable;
use InvalidArgumentException;
use Src\Repositories\TransactionRepository;

class TransactionService
{
    public function __construct(private TransactionRepository $transactions) {}

    public function findByUserId(int $userId): array
    {
        return $this->transactions->findByUserId($userId);
    }

    public function create(int $userId, array $data): array
    {
        $accountId = filter_var($data['account_id'] ?? null, FILTER_VALIDATE_INT);
        $categoryId = ($data['category_id'] ?? null) === null
            ? null
            : filter_var($data['category_id'], FILTER_VALIDATE_INT);
        $description = trim((string) ($data['descricao'] ?? ''));
        $type = (string) ($data['tipo'] ?? '');
        $amount = $data['valor'] ?? null;
        $date = (string) ($data['data_transacao'] ?? '');

        if ($accountId === false || $accountId < 1 || $description === '') {
            throw new InvalidArgumentException('Conta e descrição são obrigatórias.');
        }

        if (!in_array($type, ['receita', 'despesa'], true)) {
            throw new InvalidArgumentException('Tipo de transação inválido.');
        }

        if (!is_numeric($amount) || !is_finite((float) $amount) || (float) $amount <= 0) {
            throw new InvalidArgumentException('O valor deve ser maior que zero.');
        }

        $transactionDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (!$transactionDate || $transactionDate->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Informe uma data de transação válida.');
        }

        if (!$this->transactions->accountBelongsToUser((int) $accountId, $userId)) {
            throw new InvalidArgumentException('A conta selecionada não é válida.');
        }

        if ($categoryId === false) {
            throw new InvalidArgumentException('A categoria selecionada não é válida.');
        }

        if (
            $categoryId !== null &&
            !$this->transactions->categoryBelongsToUser((int) $categoryId, $userId, $type)
        ) {
            throw new InvalidArgumentException('A categoria selecionada não é válida para este usuário e tipo.');
        }

        $data['descricao'] = $description;
        $data['data_transacao'] = $date;

        return $this->transactions->createForUser($userId, $data);
    }
}