<?php
/* GET: every staff response to the signed-in student's requests (View Responses page). */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['student']);

jsonResponse(['success' => true, 'responses' => (new Response($pdo))->findForStudent(CRFMiddleware::userId())]);
