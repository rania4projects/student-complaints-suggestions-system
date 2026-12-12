<?php
/*
 * Administrator - Manage Categories.
 * GET  : list categories
 * POST : action = create (default) | update | delete
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['system_admin']);
$categories = new Category($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    jsonResponse(['success' => true, 'categories' => $categories->all()]);
}

CRFMiddleware::checkToken();

$data = readJsonBody();
$action = (string) ($data['action'] ?? 'create');
$name = trim((string) ($data['name'] ?? ''));
$description = trim((string) ($data['description'] ?? ''));
$description = $description !== '' ? $description : null;
$id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);

if (in_array($action, ['create', 'update'], true) && ($name === '' || mb_strlen($name) > 100)) {
    jsonError('Category name is required (up to 100 characters).', 422);
}

try {
    if ($action === 'create') {
        $categories->create($name, $description);
        jsonResponse(['success' => true, 'message' => 'Category created successfully.']);
    }

    if ($action === 'update') {
        if (!$id || !$categories->update($id, $name, $description)) {
            jsonError('Category not found.', 404);
        }
        jsonResponse(['success' => true, 'message' => 'Category updated successfully.']);
    }

    if ($action === 'delete') {
        if (!$id) {
            jsonError('Category is required.', 422);
        }
        $used = $categories->usageCount($id);
        if ($used > 0) {
            jsonError("This category is used by $used request(s) and cannot be deleted.", 409);
        }
        if (!$categories->delete($id)) {
            jsonError('Category not found.', 404);
        }
        jsonResponse(['success' => true, 'message' => 'Category deleted successfully.']);
    }
} catch (PDOException $e) {
    jsonError('A category with this name already exists.', 409);
}

jsonError('Unknown action.', 422);
