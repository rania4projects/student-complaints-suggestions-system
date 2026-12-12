<?php
/*
 * CRF Middleware
 * ----------------------------------------------------------------------
 * "CRF" is the project's name for CSRF protection
 * (Cross-Site Request Forgery). Every protected endpoint calls this
 * class first. It checks three things:
 *
 *   1. requireLogin()  - a user is signed in and the account is still active
 *   2. requireRole()   - the user's role is allowed to use this endpoint
 *   3. checkToken()    - a request that changes data carries the secret
 *                        session token, so another website cannot send it
 *                        on the user's behalf
 */
class CRFMiddleware
{
    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function requireLogin(): void
    {
        self::startSession();
        if (empty($_SESSION['user'])) {
            self::deny(401, 'Login is required.');
        }

        // A deactivated account loses access at once, even with an open session.
        $users = new User((new Database())->connect());
        if (!$users->isActive((int) $_SESSION['user']['id'])) {
            $_SESSION = [];
            session_destroy();
            self::deny(401, 'This account has been deactivated.');
        }
    }

    public static function requireRole(array $allowedRoles): void
    {
        self::requireLogin();
        $role = $_SESSION['user']['role'] ?? '';
        if (!in_array($role, $allowedRoles, true)) {
            self::deny(403, 'Access denied.');
        }
    }

    public static function userId(): int
    {
        self::requireLogin();
        return (int) $_SESSION['user']['id'];
    }

    // The secret token of this session (created once, 32 random bytes).
    public static function token(): string
    {
        self::startSession();
        if (empty($_SESSION['crf_token'])) {
            $_SESSION['crf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['crf_token'];
    }

    // Compares the token sent by JavaScript (X-CRF-Token header) with the session token.
    public static function checkToken(?string $token = null): void
    {
        self::startSession();
        $token ??= $_SERVER['HTTP_X_CRF_TOKEN'] ?? null;

        if (empty($token) || empty($_SESSION['crf_token']) || !hash_equals($_SESSION['crf_token'], $token)) {
            self::deny(419, 'Protected request token is invalid.');
        }
    }

    private static function deny(int $status, string $message): never
    {
        http_response_code($status);
        echo json_encode(['success' => false, 'message' => $message]);
        exit;
    }
}
