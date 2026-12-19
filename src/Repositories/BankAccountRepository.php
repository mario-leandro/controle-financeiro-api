<?php

namespace Src\Repositories;

use InvalidArgumentException;
use Src\Core\Database;

class BankAccountRepository
{
    private const TYPES = [
        'conta_corrente' => 'checking',
        'poupanca' => 'savings',
        'carteira' => 'wallet',
        'cartao' => 'credit_card',
        'investimento' => 'investment'
    ];

    public function __construct(private Database $database) {}

    public function findByUserId(int $userId): array
    {
        $statement = $this->database->getDbConnection()->prepare(
            "SELECT id, user_id, name AS nome,
                CASE type
                    WHEN 'checking' THEN 'conta_corrente'
                    WHEN 'savings' THEN 'poupanca'
                    WHEN 'wallet' THEN 'carteira'
                    WHEN 'credit_card' THEN 'cartao'
                    WHEN 'investment' THEN 'investimento'
                END AS tipo,
                initial_balance AS saldo_inicial,
                credit_limit AS limite_total,
                closing_day AS dia_fechamento,
                due_day AS dia_vencimento,
                active AS ativa,
                created_at
            FROM accounts
            WHERE user_id = :user_id AND active = 1
            ORDER BY created_at DESC"
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    public function createForUser(int $userId, array $data): array
    {
        $type = self::TYPES[$data['tipo'] ?? ''] ?? null;
        $name = trim((string) ($data['nome'] ?? ''));

        if ($name === '' || $type === null) {
            throw new InvalidArgumentException('Nome e tipo da conta são obrigatórios.');
        }

        $initialBalance = $this->number($data['saldo_inicial'] ?? 0, 'Saldo inicial');
        $creditLimit = $this->number($data['limite_total'] ?? 0, 'Limite total');
        $closingDay = $this->day($data['dia_fechamento'] ?? null);
        $dueDay = $this->day($data['dia_vencimento'] ?? null);

        $statement = $this->database->getDbConnection()->prepare(
            'INSERT INTO accounts
                (user_id, name, type, initial_balance, credit_limit, closing_day, due_day)
             VALUES
                (:user_id, :name, :type, :initial_balance, :credit_limit, :closing_day, :due_day)'
        );
        $statement->execute([
            'user_id' => $userId,
            'name' => $name,
            'type' => $type,
            'initial_balance' => $initialBalance,
            'credit_limit' => $creditLimit,
            'closing_day' => $closingDay,
            'due_day' => $dueDay
        ]);

        return $this->findCreated((int) $this->database->getDbConnection()->lastInsertId(), $userId);
    }

    private function findCreated(int $id, int $userId): array
    {
        foreach ($this->findByUserId($userId) as $account) {
            if ((int) $account['id'] === $id) {
                return $account;
            }
        }

        throw new \RuntimeException('A conta criada não pôde ser recuperada.');
    }

    private function number(mixed $value, string $label): float
    {
        if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 0) {
            throw new InvalidArgumentException("$label deve ser um valor numérico não negativo.");
        }

        return (float) $value;
    }

    private function day(mixed $value): ?int
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return null;
        }

        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < 1 || (int) $value > 31) {
            throw new InvalidArgumentException('Os dias de fechamento e vencimento devem estar entre 1 e 31.');
        }

        return (int) $value;
    }
}