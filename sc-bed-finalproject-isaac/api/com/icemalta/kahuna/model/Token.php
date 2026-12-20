<?php

namespace com\icemalta\kahuna\model;

require_once __DIR__ . '/../util/Database.php';

use com\icemalta\kahuna\util\Database;

class Token
{
    // Generate or replace authentication token
    public static function create(int $userId): string
    {
        $db = Database::connect();

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash("sha256", $token);

        $sql = "INSERT INTO tokens
                (user_id, token_hash, expires_at)
                VALUES
                (:user_id, :token_hash,
                DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 1 HOUR))

                ON DUPLICATE KEY UPDATE
                    token_hash = VALUES(token_hash),
                    created_at = CURRENT_TIMESTAMP,
                    expires_at = VALUES(expires_at)";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            "user_id" => $userId,
            "token_hash" => $tokenHash
        ]);

        return $token;
    }

    // Validate token and retrieve the user's ID
    public static function getUserId(string $token): ?int
    {
        $db = Database::connect();

        $sql = "SELECT user_id FROM tokens
                WHERE token_hash = :token_hash
                AND expires_at > CURRENT_TIMESTAMP";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            "token_hash" => hash("sha256", $token)
        ]);

        $userId = $stmt->fetchColumn();

        return $userId !== false ? (int) $userId : null;
    }

    // Delete token when logging out
    public static function delete(string $token): bool
    {
        $db = Database::connect();

        $sql = "DELETE FROM tokens
                WHERE token_hash = :token_hash
                AND expires_at > CURRENT_TIMESTAMP";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            "token_hash" => hash("sha256", $token)
        ]);

        return $stmt->rowCount() > 0;
    }

    // Remove expired authentication tokens
    public static function deleteExpiredTokens(): int
    {
        $db = Database::connect();

        $sql = "DELETE FROM tokens
                WHERE expires_at <= CURRENT_TIMESTAMP";

        $stmt = $db->prepare($sql);
        $stmt->execute();

        return $stmt->rowCount();
    }
}
