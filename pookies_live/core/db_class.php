<?php
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - For the database connection, I referred to one of our shoppn exercises
 *   to understand how to establish the connection. However, I encountered an issue
 *   involving the database port and used AI to help me debug the problem and identify
 *   what needed to be corrected.
 * - For input_rules.php, I first identified the validation conditions I wanted to
 *   implement. I had an idea of how to write these using conditional statements,
 *   so I started writing the logic myself and used AI to help me identify and correct
 *   mistakes in my conditions and improve the validation.
 *
 * Independently developed:
 * - Understanding the database connection requirements.
 * - Using the previous lab exercise as a reference.
 * - Identifying the input validation requirements.
 * - Deciding which conditions should be checked when users submit information.
 * - Reviewing and testing the final implementation.
 *
 * Also applies to: core/db_cred.php, core/input_rules.php
 */





// every class that uses the database extends this
// all queries are prepared statements

require_once __DIR__ . '/db_cred.php';

class db_class
{
    // one database connection shared by everything on the page
    private static ?PDO $connection = null;

    /** @var PDO */
    protected $db;

    public function __construct()
    {
        $this->db = self::connect();
    }

    public static function connect(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        if (DB_SOCKET !== '') {
            $dsn = 'mysql:unix_socket=' . DB_SOCKET . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        } else {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        }

        try {
            self::$connection = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // match the tables' collation, otherwise the analytics pages crash with "Illegal mix of collations"
            self::$connection->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            // mysql uses ghana time too (UTC+0)
            self::$connection->exec("SET time_zone = '+00:00'");
        } catch (PDOException $e) {
            // log the real error but don't show it to the visitor
            error_log('[DB] Connection failed: ' . $e->getMessage());
            throw new RuntimeException('We could not connect to the database right now.');
        }
        return self::$connection;
    }

    // select, all rows
    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // select, first row or null
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // select, just one value
    protected function fetchValue(string $sql, array $params = [])
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $value = $stmt->fetchColumn();
        return $value === false ? null : $value;
    }

    // insert / update / delete, returns how many rows changed
    protected function execute(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    // insert, returns the new id
    protected function insert(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $this->db->lastInsertId();
    }

    // for tests only: uses savepoints so every test can be undone after
    public static bool $testMode = false;
    private static int $testDepth = 0;

    public static function resetTestDepth(): void { self::$testDepth = 0; }

    protected function begin(): void
    {
        if (self::$testMode) { self::$testDepth++; $this->db->exec('SAVEPOINT app_tx' . self::$testDepth); return; }
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
        }
    }

    protected function commit(): void
    {
        if (self::$testMode) { if (self::$testDepth > 0) { $this->db->exec('RELEASE SAVEPOINT app_tx' . self::$testDepth); self::$testDepth--; } return; }
        if ($this->db->inTransaction()) {
            $this->db->commit();
        }
    }

    protected function rollback(): void
    {
        if (self::$testMode) { if (self::$testDepth > 0) { try { $this->db->exec('ROLLBACK TO SAVEPOINT app_tx' . self::$testDepth); } catch (PDOException $e) {} self::$testDepth--; } return; }
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }
}
