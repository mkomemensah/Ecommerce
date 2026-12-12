<?php

/*
 * AI Contribution: 100% AI written tests

 *
 * AI-assisted sections:
 * - I used AI as a learning and debugging assistant when working on the
 *   automated tests. I used it to understand how PHPUnit tests should be
 *   structured and how different parts of the application could be tested.
 * - I explained the functionality I wanted to test and used AI to help me
 *   identify appropriate test cases, including situations where functions
 *   should return particular results or reject invalid input.
 * - I also used AI to understand the difference between unit and integration
 *   testing and how to structure tests around individual classes and interactions
 *   between different parts of the application.
 * - When tests failed, I shared the error messages and relevant code to help
 *   identify the source of the problem and understand how to correct it.
 *
 * I still did these Independently developed:
 * - Identifying the functionality that needed to be tested.
 * - Determining the expected behaviour of the application.
 * - Running the tests and reviewing their results.
 * - Checking whether the tests reflected the intended functionality.
 * - Deciding whether suggested corrections were appropriate.
 *
 * Also applies to: tests/bootstrap.php, tests/setup_test_db.sh,
 * phpunit.xml, all files in tests/unit/ and tests/integration/
 */


// base classes all the tests use
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

// plain unit tests
abstract class PookiesTestCase extends PHPUnitTestCase
{
    protected function setUp(): void { $_POST = []; }
}

// database tests: each one runs in a transaction that gets rolled back so nothing is kept
// the app's own begin()/commit() do nothing while that's open (see tests/bootstrap.php)
abstract class PookiesDbTestCase extends PookiesTestCase
{
    protected PDO $db;
    protected function setUp(): void { parent::setUp(); $this->db = db_class::connect(); $this->db->beginTransaction(); test_tx(true); $_SESSION = []; }
    protected function tearDown(): void { test_tx(false); if ($this->db->inTransaction()) { $this->db->rollBack(); } $_SESSION = []; }
    protected function val(string $sql, array $p = []) { $s = $this->db->prepare($sql); $s->execute($p); return $s->fetchColumn(); }
    protected function loginAs(int $userId, string $role = 'customer'): void { $_SESSION['user_id'] = $userId; $_SESSION['user_role'] = $role; }
    // a new admin just for this test
    protected function makeAdmin(): int
    {
        $id = $this->makeCustomer('Admin');
        $this->db->prepare("UPDATE pookies_users SET role = 'admin' WHERE id = ?")->execute([$id]);
        return $id;
    }

    // a new customer just for this test
    protected function makeCustomer(string $first = 'Test'): int
    {
        $this->db->prepare("INSERT INTO pookies_users (first_name, last_name, email, phone, password_hash, role, status, email_verified_at, terms_accepted_at) VALUES (?, 'Customer', ?, '+233241234567', ?, 'customer', 'active', NOW(), NOW())")
            ->execute([$first, strtolower($first) . '.' . bin2hex(random_bytes(4)) . '@example.com', password_hash('Cookies#2026x', PASSWORD_DEFAULT)]);
        return (int) $this->db->lastInsertId();
    }
}
