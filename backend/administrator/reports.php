<?php
/* GET: View Reports - analytics for the administrator. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['system_admin']);

$analytics = new Analytics($pdo);

jsonResponse([
    'success' => true,
    'stats' => $analytics->counts(),
    'avgResponseMinutes' => $analytics->avgResponseMinutes(),
    'avgResolutionMinutes' => $analytics->avgResolutionMinutes(),
    'byCategory' => $analytics->requestsByCategory(),
    'byStatus' => $analytics->requestsByStatus(),
    'byPriority' => $analytics->complaintsByPriority(),
    'overTime' => $analytics->requestsOverTime(6),
    'staffWorkload' => $analytics->staffWorkload(),
]);
