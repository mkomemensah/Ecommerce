<?php
// reads the settings from .env (never put passwords in the code)
// gives us env() and the DB_* constants

if (!function_exists('env')) {
    // reads .env once and keeps it
    function env_load(): array
    {
        static $vars = null;
        if ($vars !== null) {
            return $vars;
        }
        $vars = [];
        // on the server put it at ../pookies.env (outside the web folder so nobody can download it), otherwise .env
        $project = dirname(__DIR__);
        $file = $project . '/.env';
        foreach ([getenv('POOKIES_ENV_FILE') ?: '', dirname($project) . '/pookies.env', $project . '/.env'] as $candidate) {
            if ($candidate !== '' && is_readable($candidate)) { $file = $candidate; break; }
        }
        if (is_readable($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                [$key, $value] = explode('=', $line, 2);
                $key   = trim($key);
                $value = trim($value);
                // take off quotes if there are any
                if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
                    $value = substr($value, 1, -1);
                }
                $vars[$key] = $value;
            }
        }
        return $vars;
    }

    function env(string $key, $default = null)
    {
        $vars = env_load();
        if (array_key_exists($key, $vars) && $vars[$key] !== '') {
            return $vars[$key];
        }
        return $default;
    }
}

define('DB_HOST',   (string) env('DB_HOST', '127.0.0.1'));
define('DB_PORT',   (int)    env('DB_PORT', 3306));
define('DB_NAME',   (string) env('DB_NAME', 'pookies_ecommerce'));
define('DB_USER',   (string) env('DB_USER', 'root'));
define('DB_PASS',   (string) env('DB_PASS', ''));
define('DB_SOCKET', (string) env('DB_SOCKET', ''));
