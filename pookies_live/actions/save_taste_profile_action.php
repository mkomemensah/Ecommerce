<?php
// flavour finder submit: saves their answers and works out recommendations
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'flavour_finder');
$ff = new FlavourFinderController();
$answers = $ff->cleanAnswers($_POST);
if (!$answers) { flash('error', 'Please answer every question so we can match you properly.'); redirect_to('flavour_finder'); }
$tp = new TasteProfileController();
$rec = new RecommendationController();
$uid = current_user_id();
$key = $tp->classify($answers);
$attempt = $ff->saveAttempt($uid, $answers, $key);
$_SESSION['ff_answers'] = $answers; $_SESSION['ff_attempt'] = $attempt;
if ($uid) { $tp->saveFromAnswers($uid, $answers); }
$results = $rec->recommend($answers, $uid, 6);
$setId = $rec->createSet('questionnaire', $uid, visitor_id(), $attempt, $results);
if ($uid) { flash('success', 'Your Taste Profile has been saved: ' . TasteProfileClass::PROFILES[$key][0] . '.'); }
redirect_to('recommendations', ['set' => $setId]);
