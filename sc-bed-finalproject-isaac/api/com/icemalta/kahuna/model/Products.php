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

    public static function create(
        string $serialNumber,
        string $productName,
        int $warrantyYears
    ): void {
        $db = Database::connect();

        $sql = "INSERT INTO products
            (serial_number, name, warranty_years)
            VALUES
            (:serial_number, :name, :warranty_years)";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            "serial_number" => $serialNumber,
            "name" => $productName,
            "warranty_years" => $warrantyYears
        ]);
    }
}
