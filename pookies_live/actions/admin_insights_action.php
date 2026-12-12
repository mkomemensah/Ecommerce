<?php
// admin refreshes the business insights
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_business_insights');
$_SESSION['bi_hide_demo'] = !empty($_POST['hide_demo']);   // remembered so every visit uses the same choice
try { (new BusinessInsightController())->generateBrief($_SESSION['bi_hide_demo'], true); admin_log('insights_generate'); action_done(true, 'Insights updated from the latest data.', 'admin_business_insights'); }
catch (Throwable $e) { log_error('insights: ' . $e->getMessage()); action_done(false, 'Could not update the insights.', 'admin_business_insights'); }
