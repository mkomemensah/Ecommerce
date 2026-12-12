<?php
// run once in terminal to make (or reset) the admin account with a hashed password:
// php database/create_admin.php you@example.com "YourStrongPass#1" Firstname Lastname
// (on xampp mac the php is /Applications/XAMPP/xamppfiles/bin/php)
if (PHP_SAPI !== 'cli') {
    exit('Run this script from the command line only.');
}
require_once __DIR__ . '/../core/core.php';

[$script, $email, $password, $first, $last] = array_pad($argv, 5, null);
if (!$email || !$password) {
    exit("Usage: php database/create_admin.php email password [first] [last]\n");
}
$email = strtolower(trim($email));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Invalid email address.\n");
}
if (strlen($password) < 8 || strlen($password) > 64
    || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
    || !preg_match('/\d/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)
    || preg_match('/\s/', $password)) {
    exit("Password must be 8-64 chars with upper, lower, number, special character and no spaces.\n");
}

$db   = db_class::connect();
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $db->prepare('SELECT id FROM pookies_users WHERE email = ?');
$stmt->execute([$email]);
$existing = $stmt->fetchColumn();

if ($existing) {
    $db->prepare("UPDATE pookies_users SET password_hash = ?, role = 'admin', status = 'active', email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?")
       ->execute([$hash, $existing]);
    echo "Updated existing user #$existing and made them an admin.\n";
} else {
    $db->prepare("INSERT INTO pookies_users (first_name, last_name, email, phone, password_hash, role, status, email_verified_at, terms_accepted_at)
                  VALUES (?, ?, ?, '+233000000000', ?, 'admin', 'active', NOW(), NOW())")
       ->execute([$first ?: 'Pookies', $last ?: 'Admin', $email, $hash]);
    echo "Admin created: $email\n";
}
