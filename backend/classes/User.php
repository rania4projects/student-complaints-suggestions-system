<?php
/*
 * User class
 * ----------------------------------------------------------------------
 * Parent class of Student, Staff and Administrator.
 * Holds the account operations every role shares: create, find,
 * verify password, update name, change password.
 *
 * Inheritance : Student, Staff and Administrator extend User.
 * Polymorphism: each subclass overrides getRoleLabel();
 *               User::forRole() returns the right subclass object.
 */
class User extends Model
{
    public const ROLES = ['student', 'college_staff', 'system_admin'];

    // CREATE: new account with a hashed password.
    // $studentNumber is the college student ID (students only, otherwise null).
    public function create(string $name, string $email, string $password, string $role = 'student', ?string $studentNumber = null): int
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // PDO Step 2: prepare
        $stmt = $this->pdo->prepare(
            'INSERT INTO USERS (Name, Email, StudentNumber, PasswordHash, Role)
             VALUES (:name, :email, :number, :password, :role)'
        );
        // PDO Step 3: bind
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->bindValue(':number', $studentNumber, $studentNumber === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':password', $hash, PDO::PARAM_STR);
        $stmt->bindValue(':role', $role, PDO::PARAM_STR);
        // PDO Step 4: execute
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    // A college student ID: 4 to 20 letters, digits or dashes (for example S20230001).
    public static function isValidStudentNumber(string $number): bool
    {
        return preg_match('/^[A-Za-z0-9-]{4,20}$/', $number) === 1;
    }

    // READ: is this student ID already used by another account?
    public function studentNumberTaken(string $number, ?int $exceptUserId = null): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM USERS WHERE StudentNumber = :number AND UserID <> :except LIMIT 1'
        );                                                                // Step 2
        $stmt->bindValue(':number', $number, PDO::PARAM_STR);            // Step 3
        $stmt->bindValue(':except', $exceptUserId ?? 0, PDO::PARAM_INT);
        $stmt->execute();                                                 // Step 4

        return (bool) $stmt->fetchColumn();
    }

    // READ: one account by email (used at login and registration).
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM USERS WHERE Email = :email LIMIT 1');  // Step 2
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);                                // Step 3
        $stmt->execute();                                                                  // Step 4

        $user = $stmt->fetch();
        return $user ?: null;
    }

    // READ: one account by ID (without the password hash).
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT UserID, Name, Email, StudentNumber, Role, IsActive, CreatedAt FROM USERS WHERE UserID = :id LIMIT 1'
        );                                                     // Step 2
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);          // Step 3
        $stmt->execute();                                      // Step 4

        $user = $stmt->fetch();
        return $user ?: null;
    }

    // True when the account exists and is not deactivated.
    public function isActive(int $id): bool
    {
        $user = $this->findById($id);
        return $user !== null && (int) $user['IsActive'] === 1;
    }

    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    // Polymorphism: every role class overrides this label.
    public function getRoleLabel(): string
    {
        return 'User';
    }

    // Factory: returns the correct subclass object for a stored role value.
    public static function forRole(PDO $pdo, string $role): User
    {
        return match ($role) {
            'student' => new Student($pdo),
            'college_staff' => new Staff($pdo),
            'system_admin' => new Administrator($pdo),
            default => new User($pdo),
        };
    }

    // UPDATE: a signed-in user may change their own display name.
    public function updateName(int $userId, string $name): bool
    {
        $stmt = $this->pdo->prepare('UPDATE USERS SET Name = :name WHERE UserID = :id');  // Step 2
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);                                 // Step 3
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();                                                                 // Step 4

        return true;
    }

    // UPDATE: change password only when the current password is correct.
    public function changePassword(int $userId, string $currentPassword, string $newPassword): bool
    {
        $stmt = $this->pdo->prepare('SELECT PasswordHash FROM USERS WHERE UserID = :id LIMIT 1');  // Step 2
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);                                          // Step 3
        $stmt->execute();                                                                          // Step 4
        $hash = $stmt->fetchColumn();

        if (!$hash || !$this->verifyPassword($currentPassword, $hash)) {
            return false;
        }

        $this->setPassword($userId, $newPassword);
        return true;
    }

    // UPDATE: store a new hashed password (shared by changePassword and the administrator).
    protected function setPassword(int $userId, string $newPassword): void
    {
        $stmt = $this->pdo->prepare('UPDATE USERS SET PasswordHash = :hash WHERE UserID = :id');  // Step 2
        $stmt->bindValue(':hash', password_hash($newPassword, PASSWORD_DEFAULT), PDO::PARAM_STR); // Step 3
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();                                                                         // Step 4
    }
}
