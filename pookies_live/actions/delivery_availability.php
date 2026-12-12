<?php
// sends back which delivery slots are free on a date (read only)
require_once __DIR__ . '/../core/core.php';
$date = (string) ($_GET['date'] ?? '');
$d = new DeliveryController();
json_out(['date' => $date, 'lead_hours' => $d->leadHours(), 'earliest' => $d->earliestStart()->format('D j M, g:i A'), 'slots' => $d->availability($date)]);
