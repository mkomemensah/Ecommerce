<?php
// loads the app on the TEST database only
// stops straight away if it's pointing anywhere other than pookies_test
$envFile = __DIR__ . '/test.env';
if (!is_readable($envFile)) { fwrite(STDERR, "tests/test.env is missing. Run: zsh tests/setup_test_db.sh\n"); exit(2); }
putenv('POOKIES_ENV_FILE=' . $envFile);
$_SERVER['HTTP_HOST'] = 'localhost';

require dirname(__DIR__) . '/core/core.php';

if (DB_NAME !== 'pookies_test') { fwrite(STDERR, 'SAFETY STOP: tests must use pookies_test, not ' . DB_NAME . "\n"); exit(2); }
$actual = db_class::connect()->query('SELECT DATABASE()')->fetchColumn();
if ($actual !== 'pookies_test') { fwrite(STDERR, "SAFETY STOP: connected to $actual\n"); exit(2); }

function test_tx(bool $on): void { db_class::$testMode = $on; db_class::resetTestDepth(); }

require __DIR__ . '/TestCase.php';
