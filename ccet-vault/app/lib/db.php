<?php
class Database {
    private static ?PDO $instance = null;
    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = "pgsql:host=" . (getenv('DB_HOST') ?: 'localhost') . ";dbname=" . (getenv('DB_NAME') ?: 'ccet_vault');
            self::$instance = new PDO($dsn, getenv('DB_USER') ?: 'ccet_admin', getenv('DB_PASS') ?: 'securepassword123', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        }
        return self::$instance;
    }
    public static function query(string $sql, array $params = []): PDOStatement {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
    public static function fetch(string $sql, array $params = []): ?array {
        return self::query($sql, $params)->fetch() ?: null;
    }
    public static function fetchAll(string $sql, array $params = []): array {
        return self::query($sql, $params)->fetchAll();
    }
    public static function insert(string $table, array $data): ?string {
        $cols = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_map(fn($k) => ":$k", array_keys($data)));
        return self::query("INSERT INTO {$table} ({$cols}) VALUES ({$placeholders}) RETURNING id", $data)->fetch()['id'] ?? null;
    }
    public static function update(string $table, array $data, string $where, array $whereParams = []): int {
        $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        return self::query("UPDATE {$table} SET {$sets} WHERE {$where}", array_merge($data, $whereParams))->rowCount();
    }
    public static function delete(string $table, string $where, array $params = []): int {
        return self::query("DELETE FROM {$table} WHERE {$where}", $params)->rowCount();
    }
}
