<?php
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - I used AI to help implement and troubleshoot the authentication functionality.

 * 
 * - I also used AI to understand how sessions could maintain a customer's logged-in
 *   state and how access should be handled when a customer logs out.
 *
 * - When I encountered errors involving form submissions, sessions or token
 *   validation, I shared the relevant code and used AI to help correct them.
 *
 * Independently developed:
 * - Deciding the authentication features required by the application.
 * - Defining the registration, login and password recovery processes.
 * - Determining the information required during registration.
 * - Deciding the customer experience.
 * - Testing the different authentication scenarios.
 *
 * Also applies to: controllers/CustomerController.php,
 * actions/register_action.php, actions/login_action.php,
 * actions/logout_action.php, actions/verify_email_action.php,
 * actions/resend_verification_action.php, actions/forgot_password_action.php,
 * actions/reset_password_action.php, views/auth/
 */

// everything about customer accounts: register, login, verify email, reset password, addresses, newsletter
class CustomerClass extends db_class
{
    /* ---------- registration ---------- */

    // creates the account (password gets hashed)
    public function register(array $d): array
    {
        $errors = [];
        $first = tidy_name((string) ($d['first_name'] ?? '')); $last = tidy_name((string) ($d['last_name'] ?? ''));
        $email = normalise_email((string) ($d['email'] ?? ''));
        $phone = normalise_gh_phone((string) ($d['phone'] ?? ''));
        $pw = (string) ($d['password'] ?? ''); $confirm = (string) ($d['confirm_password'] ?? '');

        // same rules as the form, checked here too so nothing gets round them
        foreach (['first_name' => [$first, 'First name'], 'last_name' => [$last, 'Last name']] as $k => [$v, $label]) {
            if (($p = input_problem($v, [$label, 2, 60, 'name'])) !== null) { $errors[$k] = $p; }
        }
        if (($p = email_problem($email, true)) !== null) { $errors['email'] = $p; }
        if ($phone === null) { $errors['phone'] = 'Enter a valid Ghana number, e.g. 024 123 4567 or +233 24 123 4567.'; }
        $pwErrors = password_problems($pw, $email);
        if ($pwErrors) { $errors['password'] = implode(' ', $pwErrors); }
        // mismatch goes under the confirm box so they know which one to fix
        if ($confirm === '') { $errors['confirm_password'] = 'Type your password again to confirm it.'; }
        elseif ($pw !== $confirm) { $errors['confirm_password'] = 'Passwords do not match.'; }
        if (empty($d['terms'])) { $errors['terms'] = 'Please accept the terms and conditions.'; }
        if (!$errors && $this->getByEmail($email)) { $errors['email'] = 'An account with this email already exists.'; }
        if ($errors) { return ['ok' => false, 'errors' => $errors]; }

        try {
            // email verification is off for this project, everyone counts as verified when they sign up
            $id = $this->insert('INSERT INTO pookies_users (first_name,last_name,email,phone,password_hash,terms_accepted_at,email_verified_at) VALUES (?,?,?,?,?,NOW(),NOW())',
                [$first, $last, $email, $phone, password_hash($pw, PASSWORD_DEFAULT)]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { return ['ok' => false, 'errors' => ['email' => 'An account with this email already exists.']]; }
            throw $e;
        }
        return ['ok' => true, 'errors' => [], 'user_id' => $id];
    }

    /* ---------- tokens ---------- */

    // random token for the email links, only the hash is saved
    private function createToken(string $table, int $userId, int $hours): string
    {
        $raw = bin2hex(random_bytes(32));
        $this->execute("DELETE FROM $table WHERE user_id = ? AND used_at IS NULL", [$userId]);
        $this->execute("INSERT INTO $table (user_id, token_hash, expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL $hours HOUR))",
            [$userId, hash('sha256', $raw)]);
        return $raw;
    }

    public function createVerificationToken(int $userId): string
    {
        return $this->createToken('pookies_email_verification_tokens', $userId, 24);
    }

    public function verifyEmail(string $raw): bool
    {
        $row = $this->fetchOne('SELECT id, user_id FROM pookies_email_verification_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()', [hash('sha256', $raw)]);
        if (!$row) { return false; }
        $this->begin();
        $this->execute('UPDATE pookies_email_verification_tokens SET used_at = NOW() WHERE id = ?', [$row['id']]);
        $this->execute('UPDATE pookies_users SET email_verified_at = NOW() WHERE id = ?', [$row['user_id']]);
        $this->commit();
        return true;
    }

    // makes a reset link
    // don't tell people if the email exists or not
    public function createResetToken(string $email): ?array
    {
        $u = $this->getByEmail(normalise_email($email));
        if (!$u || $u['status'] !== 'active') { return null; }
        return ['user' => $u, 'token' => $this->createToken('pookies_password_reset_tokens', (int) $u['id'], 1)];
    }

    public function resetTokenValid(string $raw): bool
    {
        return (bool) $this->fetchValue('SELECT id FROM pookies_password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()', [hash('sha256', $raw)]);
    }

    // sets the new password, the link only works once
    public function resetPassword(string $raw, string $pw, string $confirm): array
    {
        $row = $this->fetchOne('SELECT t.id, t.user_id, u.email, u.password_hash FROM pookies_password_reset_tokens t JOIN pookies_users u ON u.id = t.user_id
                                WHERE t.token_hash = ? AND t.used_at IS NULL AND t.expires_at > NOW()', [hash('sha256', $raw)]);
        if (!$row) { return ['This reset link is invalid or has expired. Please request a new one.']; }
        $problems = password_problems($pw, $row['email'], $confirm);
        if ($problems) { return $problems; }
        // a reset is meant to give them a different password, so the old one isn't accepted again
        if (password_verify($pw, $row['password_hash'])) { return ['Your new password must be different from your old one.']; }
        $this->begin();
        $this->execute('UPDATE pookies_users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $row['user_id']]);
        $this->execute('UPDATE pookies_password_reset_tokens SET used_at = NOW() WHERE id = ?', [$row['id']]);
        $this->commit();
        return [];
    }

    /* ---------- login ---------- */

    // checks the login, and locks it for a bit after too many wrong tries
    public function authenticate(string $email, string $password, string $ip): array
    {
        $email = normalise_email($email);
        $byEmail = (int) $this->fetchValue('SELECT COUNT(*) FROM pookies_login_attempts WHERE email = ? AND was_success = 0 AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)', [$email]);
        $byIp = (int) $this->fetchValue('SELECT COUNT(*) FROM pookies_login_attempts WHERE ip_address = ? AND was_success = 0 AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)', [$ip]);
        if ($byEmail >= 5 || $byIp >= 20) {
            return ['ok' => false, 'error' => 'Too many failed attempts. Please wait 15 minutes and try again.'];
        }
        $u = $this->getByEmail($email);
        // always check a hash (a fake one if the email doesn't exist) so nobody can tell from the speed which emails are real
        $ok = password_verify($password, $u['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG') && $u !== null;
        $this->execute('INSERT INTO pookies_login_attempts (email, ip_address, was_success) VALUES (?,?,?)', [$email, $ip, $ok ? 1 : 0]);
        if (!$ok) { return ['ok' => false, 'error' => 'Incorrect email or password.']; }
        if ($u['status'] !== 'active') { return ['ok' => false, 'error' => 'This account is not active. Please contact us.']; }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            $this->execute('UPDATE pookies_users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
        }
        $this->execute('UPDATE pookies_users SET last_login_at = NOW() WHERE id = ?', [$u['id']]);
        $this->execute('DELETE FROM pookies_login_attempts WHERE email = ? AND was_success = 0', [$email]);
        unset($u['password_hash']);
        return ['ok' => true, 'user' => $u];
    }

    /* ---------- lookups ---------- */

    public function getByEmail(string $email): ?array { return $this->fetchOne('SELECT * FROM pookies_users WHERE email = ?', [$email]); }

    public function getById(int $id): ?array
    {
        return $this->fetchOne('SELECT id, first_name, last_name, email, phone, role, status, is_demo, email_verified_at, created_at, last_login_at FROM pookies_users WHERE id = ?', [$id]);
    }

    /* ---------- account management ---------- */

    public function updateProfile(int $id, string $first, string $last, string $phoneRaw): array
    {
        $errors = [];
        $phone = normalise_gh_phone($phoneRaw); $first = tidy_name($first); $last = tidy_name($last);
        if (($p = input_problem($first, ['First name', 2, 60, 'name'])) !== null) { $errors['first_name'] = $p; }
        if (($p = input_problem($last, ['Last name', 2, 60, 'name'])) !== null)   { $errors['last_name'] = $p; }
        if ($phone === null) { $errors['phone'] = 'Enter a valid Ghana phone number.'; }
        if ($errors) { return ['ok' => false, 'errors' => $errors]; }
        $this->execute('UPDATE pookies_users SET first_name = ?, last_name = ?, phone = ? WHERE id = ?', [$first, $last, $phone, $id]);
        return ['ok' => true, 'errors' => []];
    }

    public function changePassword(int $id, string $current, string $new, string $confirm): array
    {
        $u = $this->fetchOne('SELECT email, password_hash FROM pookies_users WHERE id = ?', [$id]);
        if (!$u || !password_verify($current, $u['password_hash'])) { return ['Your current password is incorrect.']; }
        $p = password_problems($new, $u['email'], $confirm);
        if ($p) { return $p; }
        // changing to the same password isn't a change, so say so instead of "updated"
        if (password_verify($new, $u['password_hash'])) { return ['Your new password must be different from your current one.']; }
        $this->execute('UPDATE pookies_users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $id]);
        return [];
    }

    // we can't actually delete orders (accounting) so the account just gets anonymised
    public function deleteAccount(int $id, string $password): bool
    {
        $u = $this->fetchOne('SELECT password_hash, role FROM pookies_users WHERE id = ?', [$id]);
        if (!$u || $u['role'] === 'admin' || !password_verify($password, $u['password_hash'])) { return false; }
        $this->begin();
        $this->execute('DELETE FROM pookies_customer_addresses WHERE user_id = ?', [$id]);
        $this->execute('DELETE FROM pookies_taste_profiles WHERE user_id = ?', [$id]);
        $this->execute('DELETE FROM pookies_carts WHERE user_id = ?', [$id]);
        $this->execute("UPDATE pookies_users SET first_name='Deleted', last_name='Customer', email=CONCAT('deleted-', id, '@deleted.invalid'),
                        phone='+233000000000', password_hash=?, status='suspended', email_verified_at=NULL WHERE id = ?",
                        [password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $id]);
        $this->commit();
        return true;
    }

    /* ---------- addresses ---------- */

    public function listAddresses(int $userId): array
    {
        return $this->fetchAll('SELECT a.*, z.name AS zone_name FROM pookies_customer_addresses a LEFT JOIN pookies_delivery_zones z ON z.id = a.zone_id
                                WHERE a.user_id = ? ORDER BY a.is_default DESC, a.id DESC', [$userId]);
    }

    public function getAddress(int $userId, int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM pookies_customer_addresses WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    // adds or edits an address
    public function saveAddress(int $userId, array $d, ?int $id = null): array
    {
        $errors = [];
        $name = trim($d['recipient_name'] ?? ''); $line = trim($d['address_line'] ?? '');
        $phone = normalise_gh_phone($d['phone'] ?? '');
        if ($name === '') { $errors[] = 'Enter the recipient name.'; }
        if ($line === '') { $errors[] = 'Enter the street address.'; }
        if ($phone === null) { $errors[] = 'Enter a valid Ghana phone number.'; }
        $zone = !empty($d['zone_id']) ? (int) $d['zone_id'] : null;
        if ($zone !== null && !$this->fetchValue('SELECT id FROM pookies_delivery_zones WHERE id = ? AND is_active = 1', [$zone])) { $errors[] = 'Choose a valid delivery zone.'; }
        if ($errors) { return ['ok' => false, 'errors' => $errors]; }
        $default = !empty($d['is_default']) ? 1 : 0;
        $this->begin();
        if ($default) { $this->execute('UPDATE pookies_customer_addresses SET is_default = 0 WHERE user_id = ?', [$userId]); }
        $vals = [mb_substr(trim($d['label'] ?? 'Home'), 0, 60) ?: 'Home', mb_substr($name, 0, 160), $phone, mb_substr($line, 0, 255),
                 mb_substr(trim($d['area'] ?? ''), 0, 120), mb_substr(trim($d['city'] ?? 'Accra'), 0, 120) ?: 'Accra',
                 mb_substr(trim($d['landmark'] ?? ''), 0, 190), $zone, $default];
        if ($id) {
            $this->execute('UPDATE pookies_customer_addresses SET label=?, recipient_name=?, phone=?, address_line=?, area=?, city=?, landmark=?, zone_id=?, is_default=? WHERE id=? AND user_id=?', array_merge($vals, [$id, $userId]));
        } else {
            $this->execute('INSERT INTO pookies_customer_addresses (label, recipient_name, phone, address_line, area, city, landmark, zone_id, is_default, user_id) VALUES (?,?,?,?,?,?,?,?,?,?)', array_merge($vals, [$userId]));
        }
        $this->commit();
        return ['ok' => true, 'errors' => []];
    }

    public function deleteAddress(int $userId, int $id): bool
    {
        return $this->execute('DELETE FROM pookies_customer_addresses WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }

    /* ---------- newsletter ---------- */

    public function subscribe(string $email): bool
    {
        $email = normalise_email($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { return false; }
        $this->execute('INSERT INTO pookies_newsletter_subscribers (email) VALUES (?) ON DUPLICATE KEY UPDATE is_active = 1', [$email]);
        return true;
    }

    /* ---------- admin ---------- */

    public function listCustomers(string $search = '', int $limit = 25, int $offset = 0): array
    {
        $like = '%' . $search . '%';
        return $this->fetchAll("SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.status, u.is_demo, u.created_at,
                   (SELECT COUNT(*) FROM pookies_orders o WHERE o.user_id = u.id AND o.payment_status='paid' AND o.status<>'cancelled') AS paid_orders,
                   (SELECT COALESCE(SUM(o.total),0) FROM pookies_orders o WHERE o.user_id = u.id AND o.payment_status='paid' AND o.status<>'cancelled') AS total_spent,
                   tp.profile_name
            FROM pookies_users u LEFT JOIN pookies_taste_profiles tp ON tp.user_id = u.id
            WHERE u.role = 'customer' AND (? = '' OR CONCAT(u.first_name,' ',u.last_name) LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)
            ORDER BY u.created_at DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset, [$search, $like, $like, $like]);
    }

    public function countCustomers(string $search = ''): int
    {
        $like = '%' . $search . '%';
        return (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_users WHERE role='customer' AND (? = '' OR CONCAT(first_name,' ',last_name) LIKE ? OR email LIKE ? OR phone LIKE ?)", [$search, $like, $like, $like]);
    }

    // admin blocks / unblocks a customer
    public function setStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['active', 'suspended'], true)) { return false; }
        return $this->execute("UPDATE pookies_users SET status = ? WHERE id = ? AND role = 'customer'", [$status, $id]) > 0;
    }
}