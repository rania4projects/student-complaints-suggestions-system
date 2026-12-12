<?php
/*
 * Administrator class extends User.
 * ----------------------------------------------------------------------
 * User management for the System Administrator:
 * list users by role, edit, and deactivate/reactivate (soft delete).
 */
class Administrator extends User
{
    public function getRoleLabel(): string
    {
        return 'System Administrator';
    }

    // READ: accounts of the given roles (Manage Students / Manage College Staff pages).
    public function listUsers(array $roles = self::ROLES): array
    {
        $roles = array_values(array_intersect($roles, self::ROLES));
        if ($roles === []) {
            return [];
        }

        // One named placeholder per role: :role0, :role1, ...
        $placeholders = [];
        foreach ($roles as $i => $role) {
            $placeholders[] = ":role$i";
        }

        $stmt = $this->pdo->prepare(
            'SELECT UserID, Name, Email, StudentNumber, Role, IsActive, CreatedAt FROM USERS
             WHERE Role IN (' . implode(', ', $placeholders) . ')
             ORDER BY CreatedAt DESC'
        );                                                          // Step 2
        foreach ($roles as $i => $role) {
            $stmt->bindValue(":role$i", $role, PDO::PARAM_STR);     // Step 3
        }
        $stmt->execute();                                           // Step 4

        return $stmt->fetchAll();
    }

    // UPDATE: edit name, email, student ID (students only), optional new password and (staff/admin only) role.
    public function updateUser(int $userId, string $name, string $email, ?string $role, ?string $newPassword, ?string $studentNumber = null): void
    {
        $user = $this->findById($userId);
        if ($user === null) {
            throw new DomainException('User not found.');
        }

        if ($role !== null && $role !== $user['Role']) {
            $changeable = ['college_staff', 'system_admin'];
            if (!in_array($user['Role'], $changeable, true) || !in_array($role, $changeable, true)) {
                throw new DomainException('Only staff and administrator roles can be changed.');
            }
            if ($user['Role'] === 'system_admin' && $this->activeAdminCount() <= 1) {
                throw new DomainException('At least one active administrator is required.');
            }
        } else {
            $role = $user['Role'];
        }

        // Only student accounts keep a student ID.
        $studentNumber = $role === 'student' ? ($studentNumber ?? $user['StudentNumber']) : null;

        $stmt = $this->pdo->prepare(
            'UPDATE USERS SET Name = :name, Email = :email, StudentNumber = :number, Role = :role WHERE UserID = :id'
        );                                                      // Step 2
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);       // Step 3
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->bindValue(':number', $studentNumber, $studentNumber === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':role', $role, PDO::PARAM_STR);
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();                                       // Step 4

        if ($newPassword !== null && $newPassword !== '') {
            $this->setPassword($userId, $newPassword);
        }
    }

    // DELETE (soft): deactivate or reactivate an account; the request history is kept.
    public function setActive(int $userId, bool $active, int $actingAdminId): void
    {
        $user = $this->findById($userId);
        if ($user === null) {
            throw new DomainException('User not found.');
        }
        if (!$active && $userId === $actingAdminId) {
            throw new DomainException('You cannot deactivate your own account.');
        }
        if (!$active && $user['Role'] === 'system_admin' && $this->activeAdminCount() <= 1) {
            throw new DomainException('At least one active administrator is required.');
        }

        $stmt = $this->pdo->prepare('UPDATE USERS SET IsActive = :active WHERE UserID = :id');  // Step 2
        $stmt->bindValue(':active', $active ? 1 : 0, PDO::PARAM_INT);                           // Step 3
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();                                                                       // Step 4
    }

    // Number of administrator accounts (all, or only active ones).
    public function adminCount(bool $activeOnly = false): int
    {
        $sql = 'SELECT COUNT(*) FROM USERS WHERE Role = :role' . ($activeOnly ? ' AND IsActive = 1' : '');
        $stmt = $this->pdo->prepare($sql);                          // Step 2
        $stmt->bindValue(':role', 'system_admin', PDO::PARAM_STR);  // Step 3
        $stmt->execute();                                           // Step 4
        return (int) $stmt->fetchColumn();
    }

    private function activeAdminCount(): int
    {
        return $this->adminCount(true);
    }
}
