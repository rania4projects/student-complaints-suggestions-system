<?php
/* GET: tells the SPA whether a user is signed in (used when the page loads). */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['user']) || !(new User($pdo))->isActive((int) $_SESSION['user']['id'])) {
    jsonResponse(['success' => true, 'authenticated' => false]);
}

jsonResponse([
    'success' => true,
    'authenticated' => true,
    'user' => $_SESSION['user'],
    'crf_token' => CRFMiddleware::token(),
]);
