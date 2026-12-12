<?php
/* GET: workload and response/resolution time of the signed-in staff member. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['college_staff']);

jsonResponse(['success' => true, 'stats' => (new Staff($pdo))->stats(CRFMiddleware::userId())]);
