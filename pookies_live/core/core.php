<?php
// the main setup file, every page and action loads this first
// config, sessions, security headers, csrf, flash messages, login helpers etc

declare(strict_types=1);

if (defined('POOKIES_BOOTSTRAPPED')) {
    return;
}
define('POOKIES_BOOTSTRAPPED', true);
define('BASE_PATH', dirname(__DIR__));

// what counts as a sale: paid orders that aren't cancelled (normal items at their line total, each cookie lab spot as 1 of that flavour
// with an equal share of the box price). every analytics query uses this, so the numbers always match.
// a sub-query instead of a database view, because the school database account can't create views.
const SALES_LINES = <<<'SQL'
(
SELECT o.id AS order_id, o.user_id, o.is_demo,
       COALESCE(o.paid_at, o.placed_at) AS sold_at,
       DATE(COALESCE(o.paid_at, o.placed_at)) AS sold_date,
       oi.product_id, oi.quantity AS units, oi.line_total AS revenue,
       'standalone' AS source, NULL AS custom_box_id
FROM pookies_order_items oi
JOIN pookies_orders o ON o.id = oi.order_id
WHERE oi.item_type = 'product' AND oi.product_id IS NOT NULL
  AND o.payment_status = 'paid' AND o.status <> 'cancelled'
UNION ALL
SELECT o.id, o.user_id, o.is_demo,
       COALESCE(o.paid_at, o.placed_at),
       DATE(COALESCE(o.paid_at, o.placed_at)),
       cbi.product_id, 1, ROUND(oi.line_total / cb.box_quantity, 2),
       'custom_box', cb.id
FROM pookies_order_items oi
JOIN pookies_orders o ON o.id = oi.order_id
JOIN pookies_custom_boxes cb ON cb.id = oi.custom_box_id
JOIN pookies_custom_box_items cbi ON cbi.custom_box_id = cb.id
WHERE oi.item_type = 'custom_box'
  AND o.payment_status = 'paid' AND o.status <> 'cancelled'
)
SQL;


require_once __DIR__ . '/db_cred.php';
require_once __DIR__ . '/input_rules.php';

/* ---------- configuration ---------- */
define('APP_NAME',      (string) env('APP_NAME', 'POOKIES'));
define('APP_ENV',       (string) env('APP_ENV', 'local'));
define('APP_DEBUG',     filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));
// are we on https (also works behind the school server's proxy)
function request_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443'
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

// works out the site's address by itself so it runs on localhost or the school server without changing anything
// APP_URL in .env overrides it
function detect_app_url(): string
{
    $fallback = 'http://localhost/pookies';
    if (PHP_SAPI === 'cli' || empty($_SERVER['HTTP_HOST']) || empty($_SERVER['SCRIPT_NAME'])) { return $fallback; }
    // people can fake the host header, so only allow normal host characters
    $host = strtolower((string) $_SERVER['HTTP_HOST']);
    if (!preg_match('/^[a-z0-9.-]+(:\d{1,5})?$/', $host) && !preg_match('/^\[[0-9a-f:]+\](:\d{1,5})?$/', $host)) {
        $host = preg_replace('/[^a-z0-9.-]/', '', strtolower((string) ($_SERVER['SERVER_NAME'] ?? 'localhost'))) ?: 'localhost';
    }
    $script = str_replace('\\', '/', (string) realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
    $root = str_replace('\\', '/', (string) realpath(BASE_PATH));
    $base = '';
    if ($script !== '' && $root !== '' && str_starts_with($script, $root . '/')) {
        $relative = substr($script, strlen($root));                      // e.g. /actions/login_action.php
        $scriptName = (string) $_SERVER['SCRIPT_NAME'];                   // e.g. /~ama/pookies/actions/login_action.php
        if (str_ends_with($scriptName, $relative)) { $base = substr($scriptName, 0, -strlen($relative)); }
    } else {
        $base = rtrim(str_replace('\\', '/', dirname((string) $_SERVER['SCRIPT_NAME'])), '/');
    }
    $base = preg_replace('#[^A-Za-z0-9/_.~%-]#', '', $base);
    return (request_is_https() ? 'https' : 'http') . '://' . $host . rtrim($base, '/');
}

$configuredUrl = trim((string) env('APP_URL', ''));
define('APP_URL', rtrim(($configuredUrl === '' || strtolower($configuredUrl) === 'auto') ? detect_app_url() : $configuredUrl, '/'));
// the folder part of the url (e.g. /pookies), the session cookie only works inside it
define('APP_BASE_PATH', rtrim((string) parse_url(APP_URL, PHP_URL_PATH), '/'));
define('APP_TIMEZONE',  (string) env('APP_TIMEZONE', 'Africa/Accra'));
define('APP_CURRENCY',  (string) env('APP_CURRENCY', 'GHS'));
define('SESSION_IDLE_SECONDS', 1800); // 30 minutes of inactivity

date_default_timezone_set(APP_TIMEZONE);

/* ---------- error handling / logging ---------- */
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/error/error.log');
ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);

// writes errors to error/error.log
function log_error(string $message): void
{
    error_log('[' . date('Y-m-d H:i:s') . '] ' . $message);
}

/* ---------- uncaught errors: log it, show visitors a plain error page (no paths or sql) ---------- */
set_exception_handler(function (Throwable $e): void {
    log_error('Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    while (ob_get_level() > 0) { ob_end_clean(); }
    if (PHP_SAPI === 'cli') { fwrite(STDERR, $e->getMessage() . PHP_EOL); exit(1); }
    if (!headers_sent()) { http_response_code(500); header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); }
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Something went wrong | POOKIES</title>'
       . '<div style="font-family:system-ui,sans-serif;max-width:520px;margin:15vh auto;padding:0 1.5rem;color:#3B2418;text-align:center">'
       . '<h1 style="font-size:1.6rem">Something went wrong on our side</h1><p>Sorry about that. Please go back and try again in a moment.</p>'
       . '<p><a href="' . htmlspecialchars(APP_URL, ENT_QUOTES) . '/index.php" style="color:#111">Back to POOKIES</a></p></div>';
    exit;
});
register_shutdown_function(function (): void {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        log_error('Fatal: ' . $err['message'] . ' @ ' . $err['file'] . ':' . $err['line']);
    }
});

/* ---------- autoloading (core/, classes/, controllers/) ---------- */
spl_autoload_register(function (string $class): void {
    foreach (['core', 'classes', 'controllers'] as $dir) {
        $file = BASE_PATH . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

/* ---------- security headers ---------- */
// new random key every page load, only scripts with it can run
// so even if someone sneaks a script in (xss) the browser won't run it
define('CSP_NONCE', rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='));
// adds the nonce to an inline script so the browser lets it run
function nonce_attr(): string { return ' nonce="' . CSP_NONCE . '"'; }
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(self)');
    header('Cross-Origin-Opener-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' 'nonce-" . CSP_NONCE . "' https://cdn.jsdelivr.net https://js.paystack.co; script-src-attr 'none'; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com data:; "
        . "img-src 'self' data: blob: https:; media-src 'self'; "
        . "connect-src 'self' https://api.paystack.co; "
        . "frame-src 'self' https://checkout.paystack.com https://js.paystack.co; "
        . "frame-ancestors 'self'; form-action 'self' https://checkout.paystack.com; base-uri 'self'; object-src 'none'");
    header_remove('X-Powered-By');
    if (request_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

/* ---------- session (browser only, cli scripts just get an empty array) ---------- */
if (PHP_SAPI === 'cli') {
    $_SESSION = [];
} else {
    $isHttps = request_is_https();
    if (session_status() === PHP_SESSION_NONE) {
        session_name('pookies_session');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            // only for our folder so other sites on the school server can't see it
            'path'     => APP_BASE_PATH . '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    // log them out after being idle too long
    if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > SESSION_IDLE_SECONDS) {
        $wasLoggedIn = isset($_SESSION['user_id']);
        session_unset();
        session_destroy();
        session_start();
        session_regenerate_id(true);
        if ($wasLoggedIn) {
            $_SESSION['flash'][] = ['type' => 'info', 'message' => 'You were signed out after a period of inactivity.'];
        }
    }
    $_SESSION['last_activity'] = time();

    // new session id every 15 mins so a stolen cookie doesn't last long
    if (!isset($_SESSION['rotated_at'])) { $_SESSION['rotated_at'] = time(); }
    elseif (time() - (int) $_SESSION['rotated_at'] > 900) { session_regenerate_id(true); $_SESSION['rotated_at'] = time(); }

    // don't let the browser cache pages with people's info on them
    if (!empty($_SESSION['user_id']) && !headers_sent()) { header('Cache-Control: private, no-store, max-age=0'); }
}

/* ---------- output / URL helpers ---------- */

// use this when printing stuff in views, stops xss
function e($value): string
{
    // someone posting name[]=x sends an array, just show nothing
    if (is_array($value) || is_object($value)) { return ''; }
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// link to a css / js / image file
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $url = APP_URL . '/' . $path;
    // ?v=time it was changed, so browsers don't keep using the old css / js
    if (preg_match('/\.(css|js)$/', $path) && is_file(BASE_PATH . '/' . $path)) {
        $url .= '?v=' . filemtime(BASE_PATH . '/' . $path);
    }
    return $url;
}

// link to a page e.g. route('single_product', ['slug' => 'x'])
function route(string $page, array $params = []): string
{
    $query = http_build_query(array_merge(['page' => $page], $params));
    return APP_URL . '/index.php?' . $query;
}

// link to an action file (for form action="")
function action_url(string $action): string
{
    return APP_URL . '/actions/' . $action . '.php';
}

function redirect(string $url): void
{
    // remember where this form went, so if the same form comes in again it goes to the same place
    if (!empty($GLOBALS['form_once']) && isset($_SESSION['form_once'])) { $_SESSION['form_once'][$GLOBALS['form_once']] = $url; }
    // throw away any html already started so the redirect still works
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Location: ' . $url);
    exit;
}

// redirect to one of our pages
function redirect_to(string $page, array $params = []): void
{
    redirect(route($page, $params));
}

// GH₵ 12.00
function format_money($amount): string
{
    return APP_CURRENCY . ' ' . number_format((float) $amount, 2);
}

// current time in ghana
function now_accra(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE));
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// link to a photo / video only if the file is actually there, otherwise null
function media_url(?string $relativePath): ?string
{
    if (!$relativePath) {
        return null;
    }
    $relativePath = ltrim($relativePath, '/');
    if (strpos($relativePath, '..') !== false) {
        return null;
    }
    return is_file(BASE_PATH . '/' . $relativePath) ? asset($relativePath) : null;
}

// the allergens customers can tell the cookie lab to avoid: slug => [chip label, short name, words to look for]
const ALLERGENS = [
    'peanuts'   => ['Peanuts', 'peanuts', '/peanut/i'],
    'tree-nuts' => ['Tree nuts', 'tree nuts', '/tree ?nut|almond|pistachio|cashew|hazelnut|walnut|pecan|macadamia|brazil nut/i'],
    'gluten'    => ['Wheat / gluten', 'wheat', '/wheat|gluten|barley|\brye\b|spelt/i'],
    'milk'      => ['Milk', 'milk', '/milk|dairy|butter|cream|cheese|whey|lactose/i'],
    'eggs'      => ['Eggs', 'eggs', '/\begg/i'],
    'soy'       => ['Soy', 'soy', '/\bsoy/i'],
];

// works out which allergens a cookie has from the admin's "allergens" text (e.g. "Wheat, milk, eggs, soy")
// blank or "None" = no allergens
function allergen_tags(?string $text): array
{
    $t = trim((string) $text);
    if ($t === '' || preg_match('/^(none|no allergens|nil|n\/a)\.?$/i', $t)) { return []; }
    $out = [];
    foreach (ALLERGENS as $slug => [, , $re]) { if (preg_match($re, $t)) { $out[] = $slug; } }
    return $out;
}

// product photo, or the pink placeholder if it's missing
function product_image(?string $relativePath): string
{
    return media_url($relativePath) ?? asset('images/cookie-placeholder.svg');
}

/* ---------- flash messages ---------- */

// the little message at the top after you do something
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_pull(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// remembers what they typed so the form fills back in after an error
function old_set(array $data): void
{
    unset($data['password'], $data['confirm_password'], $data['csrf_token']);
    $_SESSION['old'] = $data;
}

function old(string $key, string $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function old_clear(): void
{
    unset($_SESSION['old']);
}

/* ---------- CSRF ---------- */

// csrf token for forms, one per session
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// csrf token + a one-time code for this copy of the form (stops double submits, see action_begin)
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'
         . '<input type="hidden" name="form_once" value="' . bin2hex(random_bytes(8)) . '">';
}

function csrf_verify(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// stops the request if the csrf token is wrong or missing
function csrf_require(string $redirectPage = 'home'): void
{
    if (!is_post() || !csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('error', 'Your session expired or the request was invalid. Please try again.');
        redirect_to($redirectPage);
    }
}

/* ---------- login / who can do what ---------- */

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user_id(): ?int
{
    return is_logged_in() ? (int) $_SESSION['user_id'] : null;
}

function current_user_role(): string
{
    return (string) ($_SESSION['user_role'] ?? 'guest');
}

function is_admin(): bool
{
    return is_logged_in() && current_user_role() === 'admin';
}

// logs them in with a brand new session id
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']    = (int) $user['id'];
    $_SESSION['user_role']  = (string) $user['role'];
    $_SESSION['user_name']  = (string) $user['first_name'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function logout_user(): void
{
    $keep = $_SESSION['form_once'] ?? [];                 // so a double clicked log out still knows it was done
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
    session_regenerate_id(true);
    $_SESSION = ['last_activity' => time(), 'form_once' => $keep];
}

// sends them to login if they aren't
function require_login(): void
{
    if (!is_logged_in()) {
        flash('info', 'Please log in to continue.');
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? null;
        redirect_to('login');
    }
}

// admin pages only
function require_admin(): void
{
    if (!is_logged_in()) {
        flash('info', 'Please log in to continue.');
        redirect_to('login');
    }
    if (!is_admin()) {
        flash('error', 'You do not have permission to view that page.');
        redirect_to('home');
    }
}

/* ---------- shared helpers (validation, action checks, uploads, views) ---------- */

// an id for guests that stays the same even after they log in
function visitor_id(): string
{
    if (empty($_SESSION['visitor_id'])) {
        $_SESSION['visitor_id'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['visitor_id'];
}

function normalise_email(string $email): string
{
    return strtolower(trim($email));
}

// domains nobody really uses: examples, tests and throwaway inboxes
const EMAIL_FAKE_DOMAINS = ['example.com', 'example.org', 'example.net', 'test.com', 'test.test', 'testing.com', 'fake.com', 'email.test', 'abc.com', 'xyz.com', 'asdf.com', 'qwerty.com',
    'mailinator.com', 'guerrillamail.com', 'guerrillamail.net', '10minutemail.com', 'tempmail.com', 'temp-mail.org', 'yopmail.com', 'trashmail.com', 'sharklasers.com',
    'throwawaymail.com', 'fakeinbox.com', 'maildrop.cc', 'dispostable.com', 'getnada.com', 'mailnesia.com', 'mintemail.com', 'spamgourmet.com', 'discard.email'];
// typos of the big ones -> what they meant
const EMAIL_TYPOS = ['gmial.com' => 'gmail.com', 'gmai.com' => 'gmail.com', 'gmal.com' => 'gmail.com', 'gamil.com' => 'gmail.com', 'gnail.com' => 'gmail.com', 'gmaill.com' => 'gmail.com',
    'gmail.co' => 'gmail.com', 'gmail.con' => 'gmail.com', 'gmail.cm' => 'gmail.com', 'gmail.om' => 'gmail.com', 'yahooo.com' => 'yahoo.com', 'yaho.com' => 'yahoo.com', 'yahoo.co' => 'yahoo.com',
    'yahoo.con' => 'yahoo.com', 'hotmial.com' => 'hotmail.com', 'hotmai.com' => 'hotmail.com', 'hotmail.co' => 'hotmail.com', 'hotmail.con' => 'hotmail.com', 'outlok.com' => 'outlook.com',
    'outlook.co' => 'outlook.com', 'outlook.con' => 'outlook.com', 'icloud.co' => 'icloud.com', 'icoud.com' => 'icloud.com', 'iclod.com' => 'icloud.com'];
const EMAIL_RUDE = ['fuck', 'shit', 'bitch', 'cunt', 'whore', 'slut', 'nigger', 'nigga', 'asshole', 'bastard', 'retard', 'kwasea'];

// what's wrong with an email, or null. $strict = new accounts: real looking domain, no fakes / typos / rude words, domain has to exist
function email_problem(string $email, bool $strict = false): ?string
{
    $e = trim($email);
    if ($e === '') { return 'Enter your email address.'; }
    if (preg_match('/\s/', $e)) { return 'Email addresses can\'t contain spaces.'; }
    if (strlen($e) > 190) { return 'Email address can be at most 190 characters.'; }
    if (!filter_var($e, FILTER_VALIDATE_EMAIL)) { return 'Enter a valid email address, like ama@gmail.com.'; }
    if (!$strict) { return null; }
    [$local, $domain] = explode('@', strtolower($e), 2);
    // every part of the domain is letters / numbers / hyphens and it ends in a real ending like .com or .gh
    if (!preg_match('/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,24}$/', $domain)) { return 'That email address doesn\'t end properly, it should look like ama@gmail.com.'; }
    if (isset(EMAIL_TYPOS[$domain])) { return 'Did you mean ' . $local . '@' . EMAIL_TYPOS[$domain] . '? Check the spelling of your email.'; }
    if (in_array($domain, EMAIL_FAKE_DOMAINS, true) || preg_match('/(^|\.)(test|example|invalid|localhost)$/', $domain)) { return 'Please use your real email address, test and throwaway emails aren\'t allowed.'; }
    foreach (EMAIL_RUDE as $w) { if (str_contains($local . '@' . $domain, $w)) { return 'Please use an appropriate email address.'; } }
    if (!email_domain_exists($domain)) { return 'We couldn\'t find the email provider "' . $domain . '". Check your email address for typos.'; }
    return null;
}

// does the domain take emails. only checks when the server is online (and not in the tests) so it never blocks sign up offline
function email_domain_exists(string $domain): bool
{
    static $online = null, $seen = [];
    if (env('APP_ENV') === 'testing' || !function_exists('checkdnsrr')) { return true; }
    if (in_array($domain, ['gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com', 'icloud.com', 'ashesi.edu.gh', 'live.com'], true)) { return true; }
    if ($online === null) { $online = @checkdnsrr('gmail.com', 'MX'); }
    if (!$online) { return true; }
    return $seen[$domain] ??= (@checkdnsrr($domain, 'MX') || @checkdnsrr($domain, 'A'));
}

// "  ama   serwaa " -> "ama serwaa" (capitals are sorted in the browser)
function tidy_name(string $name): string
{
    return trim(preg_replace('/\s+/u', ' ', $name));
}

// html pattern for ghana numbers (024 123 4567, +233 24 123 4567...), normalise_gh_phone() is the real check
const GH_PHONE_PATTERN = '(\\+?233|0)[ \\-]*[235]([ \\-]*[0-9]){8}';

// ghana numbers: 0XX, +233XX or 233XX all become +233XXXXXXXXX
// null if it's not a real number
function normalise_gh_phone(string $phone): ?string
{
    $p = preg_replace('/[\s\-()]/', '', trim($phone));
    if (preg_match('/^\+?233([235]\d{8})$/', $p, $m)) {
        return '+233' . $m[1];
    }
    if (preg_match('/^0([235]\d{8})$/', $p, $m)) {
        return '+233' . $m[1];
    }
    return null;
}

// list of what's wrong with a password (empty = fine)
function password_problems(string $pw, string $email = '', ?string $confirm = null): array
{
    $e = [];
    if (strlen($pw) < 8)  { $e[] = 'Use at least 8 characters.'; }
    if (strlen($pw) > 64) { $e[] = 'Use no more than 64 characters.'; }
    if (!preg_match('/[A-Z]/', $pw))        { $e[] = 'Add an uppercase letter.'; }
    if (!preg_match('/[a-z]/', $pw))        { $e[] = 'Add a lowercase letter.'; }
    if (!preg_match('/\d/', $pw))           { $e[] = 'Add a number.'; }
    if (!preg_match('/[^A-Za-z0-9]/', $pw)) { $e[] = 'Add a special character.'; }
    if (preg_match('/\s/', $pw))            { $e[] = 'Remove spaces.'; }
    $user = strtolower(strstr($email, '@', true) ?: '');
    if (strlen($user) >= 3 && strpos(strtolower($pw), $user) !== false) {
        $e[] = 'Password must not contain your email name.';
    }
    if ($confirm !== null && $confirm !== '' && $pw !== $confirm) { $e[] = 'Passwords do not match.'; }
    return $e;
}

// "Salted Caramel" -> "salted-caramel"
function slugify(string $text): string
{
    // "Café Crème" -> "cafe-creme" (not "caf-cr-me")
    $text = strtr($text, [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae', 'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'œ' => 'oe',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y', 'ß' => 'ss', 'ɛ' => 'e', 'ɔ' => 'o', 'ŋ' => 'ng',
        'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A', 'Æ' => 'AE', 'Ç' => 'C', 'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I', 'Ñ' => 'N', 'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O', 'Œ' => 'OE',
        'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ý' => 'Y', 'Ɛ' => 'E', 'Ɔ' => 'O', 'Ŋ' => 'NG', '&' => ' and ',
    ]);
    $text = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    return $text !== '' ? $text : 'item';
}

// gets a trimmed string from the form, cut to $max
function post_str(string $key, int $max = 255): string
{
    return mb_substr(trim((string) ($_POST[$key] ?? '')), 0, $max);
}

function post_int(string $key, int $default = 0): int
{
    return isset($_POST[$key]) && is_numeric($_POST[$key]) ? (int) $_POST[$key] : $default;
}

function post_money(string $key): float
{
    return isset($_POST[$key]) && is_numeric($_POST[$key]) ? round(max(0, (float) $_POST[$key]), 2) : 0.0;
}

// was this an ajax request
function wants_json(): bool
{
    return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_out(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

// only redirects back to our own site
function safe_return(string $fallbackPage, array $fallbackParams = []): string
{
    $to = (string) ($_POST['return_to'] ?? '');
    $base = rtrim(APP_URL, '/');
    if ($to !== '' && preg_match('/[\x00-\x1f\\\\]/', $to) !== 1 && ($to === $base || str_starts_with($to, $base . '/'))
        && !str_contains(substr($to, strlen($base)), '//')) {
        return $to;
    }
    return route($fallbackPage, $fallbackParams);
}

// every action file starts with this: post only, csrf check, and who's allowed in
// $access is public / auth / admin
function action_begin(string $access = 'public', string $failPage = 'home'): void
{
    $fail = function (string $msg, int $code) use ($failPage): void {
        if (wants_json()) { json_out(['ok' => false, 'message' => $msg], $code); }
        flash('error', $msg);
        redirect_to($failPage);
    };
    if (!is_post()) { $fail('Invalid request.', 405); }
    // same copy of a form sent twice (double click, refresh, back + resend) only gets done once,
    // the second one just goes where the first one went. ajax is left out cos those forms are meant to be reused
    $once = $_POST['form_once'] ?? null;
    if (is_string($once) && preg_match('/^[a-f0-9]{16}$/', $once) && !wants_json()) {
        $used = $_SESSION['form_once'] ?? [];
        if (array_key_exists($once, $used)) {
            if (empty($_SESSION['flash'])) { flash('info', 'That was already sent, so we only did it once.'); }
            $GLOBALS['form_once'] = null;
            redirect($used[$once] ?: route($failPage));
        }
        $used[$once] = '';
        $_SESSION['form_once'] = array_slice($used, -40, null, true);   // only keep the last 40
        $GLOBALS['form_once'] = $once;
    }
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!csrf_verify(is_string($token) ? $token : null)) {
        $fail('Your session expired. Please refresh the page and try again.', 419);
    }
    if ($access === 'auth' && !is_logged_in())  { $fail('Please log in to continue.', 401); }
    if ($access === 'admin' && !is_admin())     { $fail('You do not have permission to do that.', 403); }
    // a box with just spaces in it doesn't count as filled in
    foreach ($_POST as $k => $v) {
        if ($k === 'csrf_token' || !is_string($v) || $v === '' || !preg_match('/^[\s\p{Z}\x{200B}\x{FEFF}]+$/u', $v)) { continue; }
        old_set(array_diff_key($_POST, array_flip(['password', 'confirm_password', 'current_password', 'csrf_token'])));
        $rule = input_rules_for(basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '.php'))[$k] ?? null;
        $fail(($rule[0] ?? ucfirst(str_replace('_', ' ', (string) $k))) . ' can\'t be just spaces.', 422);
    }
    // tidy the spacing, then check every text box against core/input_rules.php
    input_tidy(basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '.php'));
    $problem = input_check(basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '.php'));
    if ($problem !== null) {
        old_set(array_diff_key($_POST, array_flip(['password', 'confirm_password', 'current_password', 'csrf_token'])));
        $fail($problem, 422);
    }
}

// end of an action: message + redirect (or json for ajax)
function action_done(bool $ok, string $message, string $page, array $params = [], array $extra = []): void
{
    if (wants_json()) {
        json_out(array_merge(['ok' => $ok, 'message' => $message], $extra), $ok ? 200 : 422);
    }
    flash($ok ? 'success' : 'error', $message);
    redirect(safe_return($page, $params));
}

// logs what the admin did, never breaks anything if it fails
function admin_log(string $action, ?string $entity = null, ?int $entityId = null, ?string $details = null): void
{
    try {
        $st = db_class::connect()->prepare('INSERT INTO pookies_admin_activity_logs (admin_id, action, entity_type, entity_id, details, ip_address) VALUES (?,?,?,?,?,?)');
        $st->execute([current_user_id(), $action, $entity, $entityId, $details !== null ? mb_substr($details, 0, 500) : null, client_ip()]);
    } catch (Throwable $e) {
        log_error('admin_log failed: ' . $e->getMessage());
    }
}

// checks and saves an uploaded photo, returns the path e.g. uploads/products/abc.jpg
function upload_image(array $file, string $subdir = 'products', int $maxBytes = 4194304): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image could not be uploaded.');
    }
    if ($file['size'] > $maxBytes) {
        throw new RuntimeException('Images must be 4 MB or smaller.');
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $info = @getimagesize($file['tmp_name']);
    if (!isset($allowed[$mime]) || $info === false) {
        throw new RuntimeException('Only real JPG, PNG or WebP images are allowed.');
    }
    // stop "image bombs" (small files that open up into massive pictures and crash the server)
    if ($info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 40000000) {
        throw new RuntimeException('That image is too large. Please use one under 40 megapixels.');
    }
    $subdir = preg_replace('/[^a-z]/', '', $subdir);
    $dir = BASE_PATH . '/uploads/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('Upload folder is not writable.');
    }
    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Upload folder is not writable.');
    }
    clean_image($dir . '/' . $name, $mime);
    return 'uploads/' . $subdir . '/' . $name;
}

// saves the photo again as a fresh copy
// gets rid of hidden stuff like the gps location phones add, and shrinks huge photos to 2000px
function clean_image(string $path, string $mime): void
{
    $load = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'][$mime] ?? null;
    $save = ['image/jpeg' => 'imagejpeg', 'image/png' => 'imagepng', 'image/webp' => 'imagewebp'][$mime] ?? null;
    if (!$load || !$save || !function_exists($load) || !function_exists($save)) { return; }
    try {
        $img = @$load($path);
        if (!$img) { return; }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $o = (int) (@exif_read_data($path)['Orientation'] ?? 1);
            $turn = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
            if ($turn) { $r = imagerotate($img, $turn, 0); if ($r) { imagedestroy($img); $img = $r; } }
        }
        $w = imagesx($img); $h = imagesy($img); $max = 2000;
        if ($w > $max || $h > $max) {
            $k = $max / max($w, $h);
            $s = imagescale($img, (int) round($w * $k), (int) round($h * $k));
            if ($s) { imagedestroy($img); $img = $s; }
        }
        if ($mime !== 'image/jpeg') { imagealphablending($img, false); imagesavealpha($img, true); }
        $tmp = $path . '.tmp';
        $ok = $mime === 'image/jpeg' ? imagejpeg($img, $tmp, 85) : ($mime === 'image/png' ? imagepng($img, $tmp, 6) : imagewebp($img, $tmp, 85));
        imagedestroy($img);
        if ($ok && filesize($tmp) > 0) { rename($tmp, $path); } else { @unlink($tmp); }
    } catch (Throwable $e) {
        log_error('clean_image: ' . $e->getMessage());
    }
}

/* ---------- view helpers ---------- */

// ★★★★☆
function stars(float $rating): string
{
    $full = (int) round($rating);
    return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
}

// the "▲ 12.5% vs previous" badge, $invert when lower is better
function delta_html($current, $previous, bool $invert = false): string
{
    if ($previous === null || (float) $previous == 0.0) {
        return '<span class="delta delta-na">No earlier data to compare</span>';
    }
    $pct = (($current - $previous) / abs($previous)) * 100;
    if (abs($pct) < 0.05) { return '<span class="delta delta-flat">No change vs previous</span>'; }
    $good = ($pct > 0) !== $invert;
    return '<span class="delta ' . ($good ? 'delta-up' : 'delta-down') . '">' . ($pct > 0 ? '▲' : '▼')
         . ' ' . number_format(abs($pct), 1) . '% vs previous</span>';
}

// nice name for an order status
function status_label(string $status): string
{
    return [
        'pending_payment' => 'Awaiting payment', 'confirmed' => 'Order Confirmed', 'baking' => 'Baking in Progress',
        'quality_check' => 'Quality Check & Packaging', 'ready_for_delivery' => 'Ready for Delivery',
        'out_for_delivery' => 'Out for Delivery', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled',
        'payment_failed' => 'Payment failed',
    ][$status] ?? ucfirst(str_replace('_', ' ', $status));
}

// gets a setting (cached for the request)
function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db_class::connect()->query('SELECT setting_key, setting_value FROM pookies_settings') as $r) {
                $cache[$r['setting_key']] = $r['setting_value'];
            }
        } catch (Throwable $e) { /* db not ready, just use the defaults */ }
    }
    return $cache[$key] ?? $default;
}

/* ---------- form errors (kept through the redirect) ---------- */

function form_errors_set(array $errors): void { $_SESSION['form_errors'] = $errors; }

function form_error(string $key): string
{
    $msg = $_SESSION['form_errors'][$key] ?? '';
    return $msg !== '' ? '<div class="field-error" role="alert">' . e($msg) . '</div>' : '';
}

function form_errors_clear(): void { unset($_SESSION['form_errors']); }

// after the password checks out: log in, move their guest cart over, send them where they were going
function complete_login(array $user): void
{
    login_user($user);
    try {
        (new CartClass())->mergeGuestCart((int) $user['id'], visitor_id());
        (new RecommendationClass())->claimVisitorSets((int) $user['id'], visitor_id());
        (new TasteProfileClass())->adoptSessionAnswers((int) $user['id']);
    } catch (Throwable $e) {
        log_error('complete_login: ' . $e->getMessage());
    }
    $intended = $_SESSION['intended'] ?? null;
    unset($_SESSION['intended']);
    $basePath = (string) parse_url(APP_URL, PHP_URL_PATH);
    if (is_admin()) { redirect_to('admin_dashboard'); }
    if (is_string($intended) && $intended !== '' && str_starts_with($intended, $basePath . '/') && !str_contains($intended, '//')) {
        redirect($intended);
    }
    redirect_to('my_account');
}

// a label + input with the old value and any error
// $o can have placeholder, rule, autocomplete, required, hint, value, attrs, maxlength, minlength
// emails, phones and passwords get their html limits by themselves
function form_field(string $name, string $label, string $type = 'text', array $o = []): string
{
    $val = $type === 'password' ? '' : ($o['value'] ?? old($name));
    $id = 'f_' . $name;
    $attrs = ($o['required'] ?? true) ? ' required' : '';
    $max = $o['maxlength'] ?? ['email' => 190, 'tel' => 30, 'password' => 64][$type] ?? null;
    if ($max)                       { $attrs .= ' maxlength="' . (int) $max . '"'; }
    if (!empty($o['minlength']))    { $attrs .= ' minlength="' . (int) $o['minlength'] . '"'; }
    if ($type === 'tel')            { $attrs .= ' pattern="' . GH_PHONE_PATTERN . '" inputmode="tel"'; }
    if (!empty($o['rule']))         { $attrs .= ' data-rule="' . e($o['rule']) . '"'; }
    if (!empty($o['autocomplete'])) { $attrs .= ' autocomplete="' . e($o['autocomplete']) . '"'; }
    if (!empty($o['placeholder']))  { $attrs .= ' placeholder="' . e($o['placeholder']) . '"'; }
    if (!empty($o['attrs']))        { $attrs .= ' ' . $o['attrs']; }
    $hint = !empty($o['hint']) ? '<div class="field-hint">' . e($o['hint']) . '</div>' : '';
    return '<div class="form-group"><label for="' . $id . '">' . e($label) . '</label>'
         . '<input type="' . e($type) . '" id="' . $id . '" name="' . e($name) . '" value="' . ($type === 'password' ? '' : $val) . '"' . $attrs . '>'
         . $hint . '<div class="field-error js-error" data-for="' . e($name) . '"></div>' . form_error($name) . '</div>';
}

// list of areas we deliver to (from the zones in admin)
// picking one in the area box picks the delivery zone too
function area_datalist(): string
{
    static $html = null;
    if ($html !== null) { return $html; }
    $opts = [];
    try {
        foreach ((new DeliveryController())->zones() as $z) {
            foreach (preg_split('/\s*[,;\/]\s*/', (string) $z['description']) as $area) {
                $area = trim($area);
                if ($area !== '' && !isset($opts[mb_strtolower($area)])) {
                    $opts[mb_strtolower($area)] = '<option value="' . e($area) . '" data-zone="' . (int) $z['id'] . '" data-zone-name="' . e($z['name']) . '">';
                }
            }
        }
    } catch (Throwable $e) { log_error('area_datalist: ' . $e->getMessage()); }
    ksort($opts);
    return $html = '<datalist id="pk-areas">' . implode('', $opts) . '</datalist>';
}

/* ---------- spam / abuse limits ---------- */

// limits how many times one ip can do something (e.g. 30 logins in 15 mins)
// if the table is missing it just lets them through
function rate_limit(string $bucket, int $max, int $windowSeconds): bool
{
    try {
        $pdo = db_class::connect();
        $ip = client_ip();
        $st = $pdo->prepare('SELECT COUNT(*) FROM pookies_rate_limits WHERE bucket = ? AND ip_address = ? AND created_at > (NOW() - INTERVAL ? SECOND)');
        $st->execute([$bucket, $ip, $windowSeconds]);
        if ((int) $st->fetchColumn() >= $max) { return false; }
        $pdo->prepare('INSERT INTO pookies_rate_limits (bucket, ip_address) VALUES (?, ?)')->execute([$bucket, $ip]);
        if (random_int(1, 50) === 1) { $pdo->exec('DELETE FROM pookies_rate_limits WHERE created_at < (NOW() - INTERVAL 1 DAY)'); }
        return true;
    } catch (Throwable $e) {
        log_error('rate_limit: ' . $e->getMessage());
        return true;
    }
}

// same thing but stops the action with a message
function rate_limit_or_fail(string $bucket, int $max, int $windowSeconds, string $failPage): void
{
    if (rate_limit($bucket, $max, $windowSeconds)) { return; }
    $msg = 'Too many attempts. Please wait a few minutes and try again.';
    if (wants_json()) { json_out(['ok' => false, 'message' => $msg], 429); }
    http_response_code(429);
    flash('error', $msg);
    redirect_to($failPage);
}

// keeps the session up to date if admin blocked them or their role changed
function refresh_session_user(): void
{
    if (PHP_SAPI === 'cli' || empty($_SESSION['user_id'])) { return; }
    try {
        $st = db_class::connect()->prepare('SELECT role, status FROM pookies_users WHERE id = ?');
        $st->execute([(int) $_SESSION['user_id']]);
        $u = $st->fetch();
    } catch (Throwable $e) {
        log_error('refresh_session_user: ' . $e->getMessage());
        return;
    }
    if (!$u || $u['status'] !== 'active') {
        logout_user();
        flash('info', 'You have been signed out. Please contact us if you think this is a mistake.');
        return;
    }
    $_SESSION['user_role'] = $u['role'];
}
refresh_session_user();
