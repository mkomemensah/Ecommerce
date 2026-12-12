<?php

/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 * - For the Flavour Finder, I used AI to help structure the questions, handle
 *   customer responses and understand how answers could be processed to produce
 *   relevant flavour suggestions.
 * - For the Taste Profile, I used AI to help implement how customer preferences
 *   could be saved and retrieved from the database.
 * - For recommendations, I used AI to help develop the logic for matching
 *   customer preferences with available products.
 * - I also used AI to troubleshoot issues involving saved preferences,
 *   database retrieval and displaying recommended products.
 *
 * Independently developed:
 * - Coming up with the Flavour Finder concept.
 * - Deciding what customer preferences should be considered.
 * - Determining how the Taste Profile should work.
 * - Defining the kind of recommendations customers should receive.
 * - Testing the feature and reviewing whether the recommendations made sense.
 *
 * Also applies to: classes/TasteProfileClass.php,
 * classes/RecommendationClass.php, controllers/FlavourFinderController.php,
 * controllers/TasteProfileController.php, controllers/RecommendationController.php,
 * actions/save_taste_profile_action.php, views/flavour_finder/,
 * views/taste_profile/my_profile.php, js/flavour_finder.js
 */



// flavour finder questions, checking answers and saving attempts
// the scoring is in RecommendationClass
class FlavourFinderClass extends db_class
{
    // the questions (diet options only show ones real products have)
    public function questions(): array
    {
        $diet = ['none' => 'No restrictions'];
        foreach ((new ProductClass())->dietaryOptionsInUse() as $d) { $diet[$d['slug']] = $d['name']; }
        return [
            ['key' => 'sweetness', 'title' => 'How sweet do you like your cookies?', 'options' => ['low' => 'Not too sweet', 'medium' => 'Moderately sweet', 'high' => 'Very sweet']],
            ['key' => 'chocolate_pref', 'title' => 'How do you feel about chocolate?', 'options' => ['love' => 'I love chocolate', 'little' => 'I prefer a little chocolate', 'none' => "I don't particularly enjoy chocolate"]],
            ['key' => 'chocolate_type', 'title' => 'Which chocolate do you like best?', 'options' => ['milk' => 'Milk chocolate', 'dark' => 'Dark chocolate', 'white' => 'White chocolate', 'any' => 'No preference'], 'skip_if' => ['chocolate_pref' => 'none']],
            ['key' => 'flavour', 'title' => 'What flavour are you in the mood for?', 'options' => ['chocolate' => 'Chocolate-based', 'fruity' => 'Fruity', 'nutty' => 'Nutty', 'classic' => 'Classic flavours', 'mix' => 'A mixture of different flavours']],
            ['key' => 'texture', 'title' => 'What texture do you enjoy?', 'options' => ['soft' => 'Soft', 'chewy' => 'Chewy', 'crunchy' => 'Crunchy', 'mix' => 'A mixture']],
            ['key' => 'richness', 'title' => 'How rich should it be?', 'options' => ['light' => 'Light', 'medium' => 'Moderately rich', 'rich' => 'Very rich']],
            ['key' => 'dietary', 'title' => 'Any dietary requirements?', 'options' => $diet],
            ['key' => 'occasion', 'title' => "What's the occasion?", 'options' => ['treat' => 'A treat for me', 'sharing' => 'Sharing with others', 'gift' => 'A gift']],
        ];
    }

    // only allows answers from the list, null if something's off or missing
    public function cleanAnswers(array $post): ?array
    {
        $clean = [];
        foreach ($this->questions() as $q) {
            $v = (string) ($post[$q['key']] ?? '');
            if (isset($q['skip_if'])) { foreach ($q['skip_if'] as $k => $val) { if (($clean[$k] ?? '') === $val) { $v = 'any'; } } }
            if (!isset($q['options'][$v])) { return null; }
            $clean[$q['key']] = $v;
        }
        return $clean;
    }

    // home page mini quiz: best cookies for chocolate / fruity / nutty / classic
    public function topByFamily(int $perFamily = 3): array
    {
        $rows = $this->fetchAll('SELECT p.id, p.name, p.slug, p.price, p.primary_image, p.short_description, p.flavour_notes,
                fa.chocolate_level, fa.fruity_level, fa.nutty_level, fa.classic_level
            FROM pookies_products p JOIN pookies_flavour_attributes fa ON fa.product_id = p.id
            WHERE p.is_active = 1 AND p.stock_qty > 0');
        $out = [];
        foreach (['chocolate', 'fruity', 'nutty', 'classic'] as $fam) {
            $col = $fam . '_level';
            $list = array_values(array_filter($rows, fn($r) => (int) $r[$col] >= 3));
            usort($list, fn($a, $b) => (int) $b[$col] <=> (int) $a[$col] ?: strcmp($a['name'], $b['name']));
            $out[$fam] = array_slice($list, 0, $perFamily);
        }
        return $out;
    }

    // have they bought from us before
    public function isReturning(?int $userId): bool
    {
        return $userId ? (bool) $this->fetchValue('SELECT 1 FROM ' . SALES_LINES . ' sl WHERE user_id = ? LIMIT 1', [$userId]) : false;
    }

    // saves the attempt for analytics
    public function saveAttempt(?int $userId, array $answers, string $profileKey): int
    {
        $this->begin();
        $id = $this->insert('INSERT INTO pookies_flavour_finder_attempts (attempt_token, user_id, customer_type, profile_key, completed_at) VALUES (?,?,?,?,NOW())',
            [bin2hex(random_bytes(16)), $userId, $this->isReturning($userId) ? 'returning' : 'first_time', $profileKey]);
        foreach ($answers as $k => $v) { $this->execute('INSERT INTO pookies_flavour_finder_responses (attempt_id, question_key, answer_value) VALUES (?,?,?)', [$id, $k, $v]); }
        $this->commit();
        return $id;
    }

    public function attemptAnswers(int $attemptId): array
    {
        $out = [];
        foreach ($this->fetchAll('SELECT question_key, answer_value FROM pookies_flavour_finder_responses WHERE attempt_id = ?', [$attemptId]) as $r) { $out[$r['question_key']] = $r['answer_value']; }
        return $out;
    }
}
