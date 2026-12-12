<?php
/* GET: complaints and suggestions assigned to the signed-in staff member. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['college_staff']);

$requests = (new Staff($pdo))->assignedRequests(CRFMiddleware::userId());

jsonResponse([
    'success' => true,
    'complaints' => $requests['complaints'],
    'suggestions' => $requests['suggestions'],
]);
