<?php
/* GET: all complaints of the signed-in student. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['student']);

jsonResponse(['success' => true, 'complaints' => (new Complaint($pdo))->findByStudent(CRFMiddleware::userId())]);
