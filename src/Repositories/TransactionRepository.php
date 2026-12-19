<?php

namespace Src\Repositories;

use InvalidArgumentException;
use Src\Core\Database;

class TransactionRepository
{
    private const TYPES = [
        'receita' => 'income',
        'despesa' => 'expense'
    ];

    public function __construct(private Database $database) {}

    public function findByUserId(int $userId): array
    {
        $statement = $this->database->getDbConnection()->prepare(
            "SELECT t.id, t.user_id, t.account_id, t.category_id,
                CASE t.type WHEN 'income' THEN 'receita' ELSE 'despesa' END AS tipo,
                t.description AS descricao, t.amount AS valor,
                t.payment_method AS metodo_pagamento,
                t.installments AS parcelas,
                DATE_FORMAT(t.transaction_date, '%Y-%m-%d') AS data_transacao,
                t.notes AS observacao,
                t.created_at,
                c.name AS categoria_nome,
                c.name AS category_name
             FROM transactions t
             LEFT JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id
             WHERE t.user_id = :user_id
             ORDER BY t.transaction_date DESC, t.id DESC"
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    public function accountBelongsToUser(int $accountId, int $userId): bool
    {
        $statement = $this->database->getDbConnection()->prepare(
            'SELECT 1 FROM accounts WHERE id = :id AND user_id = :user_id AND active = 1'
        );
        $statement->execute([
            'id' => $accountId,
            'user_id' => $userId
        ]);

        return (bool) $statement->fetchColumn();
    }

    public function categoryBelongsToUser(int $categoryId, int $userId, string $type): bool
    {
        $databaseType = self::TYPES[$type] ?? null;

        if ($databaseType === null) {
            throw new InvalidArgumentException('Tipo de transação inválido.');
        }

        $statement = $this->database->getDbConnection()->prepare(
            'SELECT 1 FROM categories
             WHERE id = :id AND user_id = :user_id AND type = :type'
        );
        $statement->execute([
            'id' => $categoryId,
            'user_id' => $userId,
            'type' => $databaseType
        ]);

        return (bool) $statement->fetchColumn();
    }

    public function createForUser(int $userId, array $data): array
    {
        $type = self::TYPES[$data['tipo'] ?? ''] ?? null;

        if ($type === null) {
            throw new InvalidArgumentException('Tipo de transação inválido.');
        }

        $statement = $this->database->getDbConnection()->prepare(
            'INSERT INTO transactions
                (user_id, account_id, category_id, type, description, amount,
                 payment_method, installments, transaction_date, notes, source)
             VALUES
                (:user_id, :account_id, :category_id, :type, :description, :amount,
                 :payment_method, :installments, :transaction_date, :notes, :source)'
        );
        $statement->execute([
            'user_id' => $userId,
            'account_id' => (int) $data['account_id'],
            'category_id' => $data['category_id'] === null ? null : (int) $data['category_id'],
            'type' => $type,
            'description' => trim($data['descricao']),
            'amount' => (float) $data['valor'],
            'payment_method' => $data['metodo_pagamento'] ?? null,
            'installments' => $data['parcelas'] ?? null,
            'transaction_date' => $data['data_transacao'] . ' 00:00:00',
            'notes' => $data['observacao'] ?? null,
            'source' => 'manual'
        ]);

        $id = (int) $this->database->getDbConnection()->lastInsertId();

        foreach ($this->findByUserId($userId) as $transaction) {
            if ((int) $transaction['id'] === $id) {
                return $transaction;
            }
        }

        throw new \RuntimeException('A transação criada não pôde ser recuperada.');
    }
}