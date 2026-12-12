<?php
/* GET: the category list used by the request forms (any signed-in user). */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireLogin();

jsonResponse(['success' => true, 'categories' => (new Category($pdo))->all()]);
