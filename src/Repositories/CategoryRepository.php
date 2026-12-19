<?php

namespace Src\Repositories;

use InvalidArgumentException;
use Src\Core\Database;

class CategoryRepository
{
    private const TYPES = [
        'receita' => 'income',
        'despesa' => 'expense'
    ];

    public function __construct(private Database $database) {}

    public function findByUserId(int $userId, string $type): array
    {
        $databaseType = self::TYPES[$type] ?? null;

        if ($databaseType === null) {
            throw new InvalidArgumentException('Tipo de categoria inválido.');
        }

        $statement = $this->database->getDbConnection()->prepare(
            "SELECT id, user_id, name AS nome,
                CASE type WHEN 'income' THEN 'receita' ELSE 'despesa' END AS tipo,
                color AS cor, icon AS icone, created_at
             FROM categories
             WHERE user_id = :user_id AND type = :type
             ORDER BY name"
        );
        $statement->execute([
            'user_id' => $userId,
            'type' => $databaseType
        ]);

        return $statement->fetchAll();
    }

    public function createForUser(int $userId, array $data): array
    {
        $type = self::TYPES[$data['tipo'] ?? ''] ?? null;
        $name = trim((string) ($data['nome'] ?? ''));

        if ($name === '' || $type === null) {
            throw new InvalidArgumentException('Nome e tipo da categoria são obrigatórios.');
        }

        $statement = $this->database->getDbConnection()->prepare(
            'INSERT INTO categories (user_id, name, type, color, icon)
             VALUES (:user_id, :name, :type, :color, :icon)'
        );
        $statement->execute([
            'user_id' => $userId,
            'name' => $name,
            'type' => $type,
            'color' => $data['cor'] ?? null,
            'icon' => $data['icone'] ?? null
        ]);

        $id = (int) $this->database->getDbConnection()->lastInsertId();
        $categories = $this->findByUserId($userId, (string) $data['tipo']);

        foreach ($categories as $category) {
            if ((int) $category['id'] === $id) {
                return $category;
            }
        }

        throw new \RuntimeException('A categoria criada não pôde ser recuperada.');
    }
}
