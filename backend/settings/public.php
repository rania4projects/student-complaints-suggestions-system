<?php
/* GET: settings the login page needs before anyone signs in (college name, registration on/off). */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

jsonResponse(['success' => true, 'settings' => (new Setting($pdo))->publicSettings()]);
