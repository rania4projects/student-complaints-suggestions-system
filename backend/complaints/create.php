<?php
/* POST: a student submits a new complaint. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['student']);
CRFMiddleware::checkToken();

$data = readJsonBody();
$title = trim((string) ($data['title'] ?? ''));
$description = trim((string) ($data['description'] ?? ''));
$categoryId = filter_var($data['categoryId'] ?? null, FILTER_VALIDATE_INT);
$priority = (string) ($data['priority'] ?? 'Medium');

if ($title === '' || mb_strlen($title) > 180 || $description === '' || !in_array($priority, RequestType::PRIORITIES, true)) {
    jsonError('Complete all complaint fields.', 422);
}
if (!$categoryId || !(new Category($pdo))->exists($categoryId)) {
    jsonError('Select one of the listed categories.', 422);
}

// System setting: the most open requests one student may have (0 = no limit).
$maxOpen = (new Setting($pdo))->maxOpenRequests();
if (!(new Student($pdo))->canSubmitMore(CRFMiddleware::userId(), $maxOpen)) {
    jsonError("You already have $maxOpen open requests. Wait until one is resolved.", 409);
}

$id = (new Complaint($pdo))->create(CRFMiddleware::userId(), $categoryId, $title, $description, $priority);

jsonResponse(['success' => true, 'complaintId' => $id, 'message' => 'Complaint created successfully.']);
