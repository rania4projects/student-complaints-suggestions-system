<?php
/* POST: a student rates a Resolved or Closed complaint from 1 to 5. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['student']);
CRFMiddleware::checkToken();

$data = readJsonBody();
$id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
$rating = filter_var($data['rating'] ?? null, FILTER_VALIDATE_INT);
$comment = trim((string) ($data['comment'] ?? ''));

if (!$id || $rating === false || $rating < 1 || $rating > 5 || mb_strlen($comment) > 500) {
    jsonError('Rating must be between 1 and 5, with an optional comment up to 500 characters.', 422);
}

if (!(new Complaint($pdo))->saveRating($id, CRFMiddleware::userId(), $rating, $comment)) {
    jsonError('You can rate a complaint only after it is resolved or closed.', 409);
}

jsonResponse(['success' => true, 'message' => 'Rating saved successfully.']);
