<?php


/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - For the automatic review-checking functionality, I used AI to help work
 *   through the validation logic and understand how submitted reviews could
 *   be checked against the conditions I wanted the application to enforce.
 * - I also used AI to troubleshoot issues involving review eligibility,
 *   duplicate submissions and retrieving reviews for individual products.
 *
 * Independently developed:
 * - Deciding to include customer reviews.
 * - Determining what information customers should provide.
 * - Defining the conditions for submitting a review.
 * - Deciding how reviews should be presented to other customers.
 * - Testing the review submission and validation process.
 *
 * Also applies to: controllers/ReviewController.php,
 * actions/submit_review_action.php, views/account/my_reviews.php
 */


// reviews, only from people who actually bought and paid for the cookie
// they go up straight away unless the auto check flags them for admin
class ReviewClass extends db_class
{
    // the order that proves they bought it, or null
    public function purchaseOrderId(int $userId, int $productId): ?int
    {
        $id = $this->fetchValue('SELECT order_id FROM ' . SALES_LINES . ' sl WHERE user_id = ? AND product_id = ? ORDER BY sold_at DESC LIMIT 1', [$userId, $productId]);
        return $id ? (int) $id : null;
    }

    public function mine(int $userId, int $productId): ?array
    {
        return $this->fetchOne('SELECT * FROM pookies_reviews WHERE user_id = ? AND product_id = ?', [$userId, $productId]);
    }

    // words that send a review to admin to check first (whole words only)
    private const BLOCKED_WORDS = ['fuck', 'fucking', 'shit', 'bitch', 'bastard', 'asshole', 'dick', 'cunt', 'whore', 'slut', 'nigger', 'nigga', 'retard', 'idiot', 'stupid', 'kwasea', 'aboa', 'scam', 'fraud', 'thief'];

    // holds a review for admin if it has links, phone numbers, bad words or spam
    public function autoCheck(string $title, string $body): ?string
    {
        $text = trim($title . ' ' . $body);
        if ($text === '') { return null; } // star-only reviews are fine
        if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text)) { return 'Contains an email address'; }
        if (preg_match('~(https?://|www\.|\b[a-z0-9-]+\.(com|net|org|io|co|gh|me|ly|xyz|shop)\b)~i', $text)) { return 'Contains a link'; }
        if (preg_match('/(\+?\d[\d\s\-().]{7,}\d)/', $text, $m) && strlen(preg_replace('/\D/', '', $m[1])) >= 9) { return 'Contains a phone number'; }
        $lower = mb_strtolower($text);
        foreach (self::BLOCKED_WORDS as $w) {
            if (preg_match('/\b' . preg_quote($w, '/') . '\b/u', $lower)) { return 'Possible offensive language or accusation ("' . $w . '")'; }
        }
        $letters = preg_replace('/[^A-Za-z]/', '', $text);
        if (strlen($letters) >= 20 && strlen(preg_replace('/[^A-Z]/', '', $letters)) / strlen($letters) > 0.7) { return 'Mostly capital letters'; }
        if (preg_match('/(.)\1{7,}/u', $text)) { return 'Repeated characters (possible spam)'; }
        return null;
    }

    // add or edit a review
    public function submit(int $userId, int $productId, int $rating, string $title, string $body): array
    {
        $orderId = $this->purchaseOrderId($userId, $productId);
        if (!$orderId) { return ['ok' => false, 'message' => 'Only customers who have bought this cookie can review it.']; }
        if ($rating < 1 || $rating > 5) { return ['ok' => false, 'message' => 'Please choose a star rating.']; }
        // same tidying and checks as the form, here too so nobody gets random numbers or keyboard mashing in by skipping it
        $title = tidy_text($title, false); $body = tidy_text($body, true);
        foreach ([[$title, 'Review headline', 120], [$body, 'Review', 2000]] as [$v, $label, $max]) {
            if (($p = input_problem($v, [$label, 0, $max, 'prose'])) !== null) { return ['ok' => false, 'message' => $p]; }
        }
        $existing = $this->mine($userId, $productId);
        if ($existing && $existing['status'] === 'rejected') {
            return ['ok' => false, 'message' => 'This review was hidden by POOKIES and can no longer be edited. Please contact us if you think this is a mistake.'];
        }
        $title = mb_substr(trim($title), 0, 120);
        $body = trim($body);
        $flag = $this->autoCheck($title, $body);
        $status = $flag ? 'pending' : 'approved';
        $this->execute("INSERT INTO pookies_reviews (user_id, product_id, order_id, rating, title, body, status, flag_reason) VALUES (?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE rating = VALUES(rating), title = VALUES(title), body = VALUES(body), status = VALUES(status), flag_reason = VALUES(flag_reason), admin_note = NULL",
            [$userId, $productId, $orderId, $rating, $title, $body, $status, $flag]);
        if ($flag) {
            try { $this->notifyAdmins($productId, $flag); } catch (Throwable $e) { log_error('review flag notify: ' . $e->getMessage()); }
            return ['ok' => true, 'message' => 'Thanks! Your review is being checked and will appear shortly.'];
        }
        return ['ok' => true, 'message' => $existing ? 'Your review has been updated.' : 'Thanks! Your review is now live.'];
    }

    // lets admin know a review is waiting
    private function notifyAdmins(int $productId, string $reason): void
    {
        $this->execute('INSERT INTO pookies_admin_activity_logs (admin_id, action, entity_type, entity_id, details, ip_address) VALUES (NULL, ?, ?, ?, ?, ?)',
            ['review_held', 'product', $productId, 'Automatic check: ' . $reason, client_ip()]);
    }

    public function forProduct(int $productId, int $limit = 20): array
    {
        return $this->fetchAll("SELECT r.id, r.rating, r.title, r.body, r.created_at, r.admin_reply, r.replied_at, CONCAT(u.first_name, ' ', LEFT(u.last_name, 1), '.') AS author
            FROM pookies_reviews r JOIN pookies_users u ON u.id = r.user_id WHERE r.product_id = ? AND r.status = 'approved' ORDER BY r.created_at DESC LIMIT " . (int) $limit, [$productId]);
    }

    public function latestApproved(int $limit = 3): array
    {
        return $this->fetchAll("SELECT r.id, r.rating, r.title, r.body, r.created_at, p.name AS product_name, p.slug, p.primary_image, CONCAT(u.first_name, ' ', LEFT(u.last_name, 1), '.') AS author
            FROM pookies_reviews r JOIN pookies_users u ON u.id = r.user_id JOIN pookies_products p ON p.id = r.product_id
            WHERE r.status = 'approved' AND r.body IS NOT NULL AND r.body <> '' ORDER BY r.created_at DESC LIMIT " . (int) $limit);
    }

    // average and how many of each star
    public function summary(int $productId): array
    {
        $rows = $this->fetchAll("SELECT rating, COUNT(*) n FROM pookies_reviews WHERE product_id = ? AND status = 'approved' GROUP BY rating", [$productId]);
        $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]; $total = 0; $sum = 0;
        foreach ($rows as $r) { $dist[(int) $r['rating']] = (int) $r['n']; $total += (int) $r['n']; $sum += (int) $r['rating'] * (int) $r['n']; }
        return ['count' => $total, 'average' => $total ? round($sum / $total, 1) : 0.0, 'dist' => $dist];
    }

    public function byUser(int $userId): array
    {
        return $this->fetchAll('SELECT r.*, p.name AS product_name, p.slug, p.primary_image FROM pookies_reviews r JOIN pookies_products p ON p.id = r.product_id WHERE r.user_id = ? ORDER BY r.updated_at DESC', [$userId]);
    }

    // cookies they bought but haven't reviewed yet
    public function reviewable(int $userId): array
    {
        return $this->fetchAll('SELECT DISTINCT p.id, p.name, p.slug, p.primary_image FROM ' . SALES_LINES . ' v JOIN pookies_products p ON p.id = v.product_id
            WHERE v.user_id = ? AND NOT EXISTS (SELECT 1 FROM pookies_reviews r WHERE r.user_id = v.user_id AND r.product_id = v.product_id) ORDER BY p.name', [$userId]);
    }

    public function adminList(string $status = ''): array
    {
        return $this->fetchAll("SELECT r.*, p.name AS product_name, CONCAT(u.first_name, ' ', u.last_name) AS author, u.email
            FROM pookies_reviews r JOIN pookies_products p ON p.id = r.product_id JOIN pookies_users u ON u.id = r.user_id
            WHERE (? = '' OR r.status = ?) ORDER BY (r.status = 'pending') DESC, r.created_at DESC LIMIT 200", [$status, $status]);
    }

    // publish, hold or hide, hiding needs a reason
    public function moderate(int $id, string $status, ?string $note): bool
    {
        if (!in_array($status, ['approved', 'rejected', 'pending'], true)) { return false; }
        return $this->execute('UPDATE pookies_reviews SET status = ?, admin_note = ?, flag_reason = IF(? = \'approved\', NULL, flag_reason) WHERE id = ?',
            [$status, $note !== null ? mb_substr($note, 0, 255) : null, $status, $id]) >= 0;
    }

    // pookies replies to a review publicly, empty text removes the reply
    public function reply(int $id, string $text): ?string
    {
        $text = tidy_text($text, true);
        if (($p = input_problem($text, ['Reply', 0, 1000, 'prose'])) !== null) { return $p; }
        $this->execute('UPDATE pookies_reviews SET admin_reply = ?, replied_at = ? WHERE id = ?', [$text !== '' ? mb_substr($text, 0, 1000) : null, $text !== '' ? date('Y-m-d H:i:s') : null, $id]);
        return null;
    }

    public function counts(): array
    {
        $rows = $this->fetchAll('SELECT status, COUNT(*) n FROM pookies_reviews GROUP BY status');
        $out = ['approved' => 0, 'pending' => 0, 'rejected' => 0];
        foreach ($rows as $r) { $out[$r['status']] = (int) $r['n']; }
        return $out;
    }

    public function delete(int $id): void { $this->execute('DELETE FROM pookies_reviews WHERE id = ?', [$id]); }
}
