<?php
namespace App\Core;

use PDO;
use PDOException;

// Load centralized configuration
require_once __DIR__ . '/../../config/app.php';

class Database {
    private static $connection = null;

    public static function getConnection() {
        if (self::$connection === null) {
            $host    = DB_HOST;
            $port    = defined('DB_PORT') ? (int) DB_PORT : 3306;
            $db      = DB_NAME;
            $user    = DB_USER;
            $pass    = DB_PASS;
            $charset = DB_CHARSET;

            $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$connection = new PDO($dsn, $user, $pass, $options);
            } catch (PDOException $e) {
                throw new PDOException($e->getMessage(), (int)$e->getCode());
            }
        }

        return self::$connection;
    }
}