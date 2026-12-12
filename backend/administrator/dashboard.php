<?php
/* GET: administrator dashboard - totals and the most recent requests. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['system_admin']);

jsonResponse([
    'success' => true,
    'stats' => (new Analytics($pdo))->counts(),
    'recent' => array_slice((new Assignment($pdo))->allRequests(), 0, 5),
]);
