<?php

namespace com\icemalta\kahuna\model;

require_once __DIR__ . '/../util/Database.php';

use com\icemalta\kahuna\util\Database;

class Registration
{
    public static function isRegistered(string $serialNumber): bool
    {
        $db = Database::connect();

        $sql = "SELECT 1 FROM registrations
            WHERE serial_number = :serial_number";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            "serial_number" => $serialNumber
        ]);

        return (bool) $stmt->fetchColumn();
    }
    public static function findByUserId(int $userId): array
    {
        $db = Database::connect();

        $sql = "
        SELECT
            p.serial_number AS serialNumber,
            p.name AS productName,
            p.warranty_years AS warrantyYears,
            r.purchase_date AS purchaseDate,
            r.registered_at AS registeredAt,

            DATE_ADD(
                r.purchase_date,
                INTERVAL p.warranty_years YEAR
            ) AS warrantyExpiry,

            GREATEST(
                DATEDIFF(
                    DATE_ADD(
                        r.purchase_date,
                        INTERVAL p.warranty_years YEAR
                    ),
                    CURRENT_DATE
                ),
                0
            ) AS warrantyRemainingDays

        FROM registrations r
        INNER JOIN products p
            ON r.serial_number = p.serial_number
        WHERE r.user_id = :user_id
        ORDER BY r.registered_at DESC";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            "user_id" => $userId
        ]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function register(
        int $userId,
        string $serialNumber,
        string $purchaseDate
    ): int {
        $db = Database::connect();

        $sql = "INSERT INTO registrations
            (user_id, serial_number, purchase_date)
            VALUES
            (:user_id, :serial_number, :purchase_date)";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            "user_id" => $userId,
            "serial_number" => $serialNumber,
            "purchase_date" => $purchaseDate
        ]);

        return (int) $db->lastInsertId();
    }


    public static function findBySerialNumber(
        int $userId,
        string $serialNumber
    ): ?array {
        $db = Database::connect();

        $sql = "SELECT
                p.serial_number AS serialNumber,
                p.name AS productName,
                p.warranty_years AS warrantyYears,
                r.purchase_date AS purchaseDate,
                r.registered_at AS registeredAt,

                DATE_ADD(
                    r.purchase_date,
                    INTERVAL p.warranty_years YEAR
                ) AS warrantyExpiry,

                GREATEST(
                    DATEDIFF(
                        DATE_ADD(
                            r.purchase_date,
                            INTERVAL p.warranty_years YEAR
                        ),
                        CURRENT_DATE
                    ),
                    0
                ) AS warrantyRemainingDays

            FROM registrations r
            INNER JOIN products p
                ON r.serial_number = p.serial_number

            WHERE r.user_id = :user_id
            AND r.serial_number = :serial_number";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            "user_id" => $userId,
            "serial_number" => $serialNumber
        ]);

        $product = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $product !== false ? $product : null;
    }

}