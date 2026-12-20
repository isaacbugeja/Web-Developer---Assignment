<?php

namespace com\icemalta\kahuna\model;

require_once __DIR__ . '/../util/Database.php';

use com\icemalta\kahuna\util\Database;

class Products
{
    // Check whether a product exists
    public static function exists(string $serialNumber): bool
    {
        $db = Database::connect();

        $sql = "SELECT 1 FROM products
                WHERE serial_number = :serial_number";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            "serial_number" => $serialNumber
        ]);

        return (bool) $stmt->fetchColumn();
    }
}
