<?php

namespace com\icemalta\kahuna\model;

require_once __DIR__ . '/../util/Database.php';

use com\icemalta\kahuna\util\Database;

class Registration
{
    public static function findByUserId(int $userId): array
    {
        $db = Database::connect();

        $sql = "SELECT
                    p.serial_number AS serialNumber,
                    p.name AS productName,
                    p.warranty_years AS warrantyYears,
                    r.purchase_date AS purchaseDate,
                    r.registered_at AS registeredAt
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
}