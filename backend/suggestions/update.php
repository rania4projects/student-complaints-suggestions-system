<?php
/* POST: a student edits their own suggestion while it is still Submitted. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['student']);
CRFMiddleware::checkToken();

$data = readJsonBody();
$id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
$title = trim((string) ($data['title'] ?? ''));
$description = trim((string) ($data['description'] ?? ''));
$categoryId = filter_var($data['categoryId'] ?? null, FILTER_VALIDATE_INT);

if (!$id || $title === '' || mb_strlen($title) > 180 || $description === '') {
    jsonError('Complete all suggestion fields.', 422);
}
if (!$categoryId || !(new Category($pdo))->exists($categoryId)) {
    jsonError('Select one of the listed categories.', 422);
}

$updated = (new Suggestion($pdo))->updateOwned($id, CRFMiddleware::userId(), $title, $description, $categoryId);
if (!$updated) {
    jsonError('Only your suggestions with status Submitted can be updated.', 409);
}

jsonResponse(['success' => true, 'message' => 'Suggestion updated successfully.']);
