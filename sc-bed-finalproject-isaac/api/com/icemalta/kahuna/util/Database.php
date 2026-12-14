<?php

namespace com\icemalta\kahuna\util;

use PDO;

class Database
{
    private static ?PDO $connection = null;

    public static function connect(): PDO
    {
        if (self::$connection === null) {
            self::$connection = new PDO(
                "mysql:host=mariadb;dbname=kahuna;charset=utf8mb4",
                "root",
                "root"
            );

            self::$connection->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );
        }

        return self::$connection;
    }
}