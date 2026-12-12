<?php
/* GET: all suggestions of the signed-in student. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['student']);

jsonResponse(['success' => true, 'suggestions' => (new Suggestion($pdo))->findByStudent(CRFMiddleware::userId())]);
