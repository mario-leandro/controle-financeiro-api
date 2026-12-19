<?php

namespace Src\Services;

use InvalidArgumentException;
use Src\Repositories\AuthRepository;

class AuthService {
    public function __construct(
        private AuthRepository $AuthRepository
    ) {}

    public function create(string $name, string $email, string $password): bool {
        if (empty($name) || empty($email) || empty($password)) {
            throw new InvalidArgumentException("Todos os campos são obrigatórios.");
        }

        if (trim($name) === '') {
            throw new InvalidArgumentException(
                "O nome é obrigatório."
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                "E-mail inválido."
            );
        }

        if (strlen($password) < 6) {
            throw new InvalidArgumentException(
                "A senha deve possuir pelo menos 6 caracteres."
            );
        }

        $existingUser = $this->AuthRepository->findByEmail($email);

        if (!empty($existingUser)) {
            throw new InvalidArgumentException(
                "Já existe um usuário com este e-mail."
            );
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        $userData = [
            'name' => $name,
            'email' => $email,
            'password' => $passwordHash
        ];

        return $this->AuthRepository->create($userData);
    }

    public function findByEmail(string $email): ?array {
        return $this->AuthRepository->findByEmail($email);
    }

    public function findById(int $id): ?array {
        return $this->AuthRepository->findById($id) ?: null;
    }

    public function updateName(int $id, string $name): ?array {
        if (trim($name) === '') {
            throw new InvalidArgumentException("O nome é obrigatório.");
        }

        if (!$this->AuthRepository->updateById($id, ['name' => trim($name)])) {
            return null;
        }

        return $this->findById($id);
    }
}