<?php

namespace App\Core;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $connection = null;
    private static array $config = [];

    public static function connect(array $config): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        self::$config = $config;

        try {
            $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4";

            self::$connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );

            return self::$connection;

        } catch (PDOException $e) {
            throw new \Exception("Database Connection Failed: " . $e->getMessage());
        }
    }

    public static function getInstance(): PDO
    {
        if (self::$connection === null) {
            throw new \Exception("Database not connected. Call Database::connect() first.");
        }
        return self::$connection;
    }

    public static function query(string $sql, array $bindings = []): \PDOStatement
    {
        $connection = self::getInstance();
        $statement = $connection->prepare($sql);
        $statement->execute($bindings);
        return $statement;
    }

    public static function select(string $sql, array $bindings = []): array
    {
        return self::query($sql, $bindings)->fetchAll();
    }

    public static function selectOne(string $sql, array $bindings = []): ?array
    {
        return self::query($sql, $bindings)->fetch() ?: null;
    }

    public static function insert(string $sql, array $bindings = []): int
    {
        self::query($sql, $bindings);
        return (int) self::getInstance()->lastInsertId();
    }

    public static function update(string $sql, array $bindings = []): int
    {
        return self::query($sql, $bindings)->rowCount();
    }

    public static function delete(string $sql, array $bindings = []): int
    {
        return self::query($sql, $bindings)->rowCount();
    }

    public static function transaction(callable $callback)
    {
        $connection = self::getInstance();
        try {
            $connection->beginTransaction();
            $result = $callback($connection);
            $connection->commit();
            return $result;
        } catch (\Exception $e) {
            $connection->rollBack();
            throw $e;
        }
    }

    public static function close(): void
    {
        self::$connection = null;
    }
}
