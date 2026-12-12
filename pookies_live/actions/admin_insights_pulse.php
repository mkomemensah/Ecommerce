<?php
// the insights page asks this every 30 seconds: has anything changed? (read only, admins only)
require_once __DIR__ . '/../core/core.php';
if (!is_admin()) { json_out(['ok' => false], 403); }
session_write_close();   // only reading, don't hold the session up for other tabs
try { json_out(['ok' => true, 'stamp' => (new BusinessInsightController())->changeStamp()]); }
catch (Throwable $e) { log_error('insights pulse: ' . $e->getMessage()); json_out(['ok' => false], 500); }
