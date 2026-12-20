<?php

namespace com\icemalta\kahuna\model;

require_once __DIR__ . '/../util/Database.php';

use com\icemalta\kahuna\util\Database;

class Users
{
    // Check whether an email is already registered
    public static function emailExists(string $email): bool
    {
        $db = Database::connect();

        $sql = "SELECT 1 FROM users WHERE email = :email";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            "email" => $email
        ]);

        return (bool) $stmt->fetchColumn();
    }

    // Create a new user
    public static function create(
        string $name,
        string $email,
        string $passwordHash,
        string $role
    ): int {
        $db = Database::connect();

        $sql = "INSERT INTO users
                (name, email, password_hash, role)
                VALUES
                (:name, :email, :password_hash, :role)";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            "name" => $name,
            "email" => $email,
            "password_hash" => $passwordHash,
            "role" => $role
        ]);

        return (int) $db->lastInsertId();
    }

    public static function findByEmail(string $email): ?array
    {
        $db = Database::connect();

        $sql = "SELECT id, name, email, password_hash, role
            FROM users 
            WHERE email = :email";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            "email" => $email
        ]);

        $user = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $user !== false ? $user : null;
    }

    public static function isAdmin(int $userId): bool
    {
        $db = Database::connect();

        $sql = "SELECT role FROM users
            WHERE id = :user_id";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            "user_id" => $userId
        ]);

        return $stmt->fetchColumn() === "admin";
    }
}
