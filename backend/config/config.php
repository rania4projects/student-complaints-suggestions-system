<?php
/*
 * General application configuration, loaded first by every endpoint.
 * No account data is stored in this file.
 */

define('APP_NAME', 'Student Complaints & Suggestions Management System');

// Every endpoint answers with JSON.
header('Content-Type: application/json; charset=utf-8');

// Session cookie: not readable from JavaScript, and only sent by this site.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
    session_start();
}

// Class autoloading: "new Complaint(...)" loads backend/classes/Complaint.php automatically.
spl_autoload_register(function (string $class): void {
    foreach (['classes', 'middleware'] as $folder) {
        $file = __DIR__ . "/../$folder/$class.php";
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// Reads the JSON body sent by RequestManager (JavaScript) as an array.
function readJsonBody(): array
{
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

// Sends a JSON answer with an HTTP status code and stops the script.
function jsonResponse(array $body, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

// Sends a JSON error answer and stops the script.
function jsonError(string $message, int $status): never
{
    jsonResponse(['success' => false, 'message' => $message], $status);
}
