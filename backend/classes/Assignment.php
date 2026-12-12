<?php
/*
 * Assignment class
 * ----------------------------------------------------------------------
 * Administrator view of all requests and assignment of a request to an
 * active college staff member.
 */
class Assignment extends Model
{
    // READ: every complaint and suggestion, newest first, with student and staff names.
    public function allRequests(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.ComplaintID AS id, 'complaint' AS type, c.Title AS title, c.Status AS status,
                    c.Priority AS priority, u.Name AS studentName, c.AssignedStaffID AS assignedStaffId,
                    st.Name AS staffName, cat.CategoryName AS category, c.CreatedAt AS createdAt
             FROM COMPLAINTS c
             JOIN USERS u ON u.UserID = c.StudentID
             JOIN CATEGORIES cat ON cat.CategoryID = c.CategoryID
             LEFT JOIN USERS st ON st.UserID = c.AssignedStaffID
             UNION ALL
             SELECT s.SuggestionID, 'suggestion', s.Title, s.Status,
                    NULL, u.Name, s.AssignedStaffID,
                    st.Name, cat.CategoryName, s.CreatedAt
             FROM SUGGESTIONS s
             JOIN USERS u ON u.UserID = s.StudentID
             JOIN CATEGORIES cat ON cat.CategoryID = s.CategoryID
             LEFT JOIN USERS st ON st.UserID = s.AssignedStaffID
             ORDER BY createdAt DESC"
        );                  // Step 2 (no values to bind)
        $stmt->execute();   // Step 4

        return $stmt->fetchAll();
    }

    // READ: active college staff that can receive requests.
    public function activeStaff(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT UserID, Name, Email FROM USERS
             WHERE Role = :role AND IsActive = 1
             ORDER BY Name'
        );                                                          // Step 2
        $stmt->bindValue(':role', 'college_staff', PDO::PARAM_STR); // Step 3
        $stmt->execute();                                           // Step 4

        return $stmt->fetchAll();
    }

    public function isActiveStaff(int $staffId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM USERS WHERE UserID = :id AND Role = :role AND IsActive = 1'
        );                                                          // Step 2
        $stmt->bindValue(':id', $staffId, PDO::PARAM_INT);          // Step 3
        $stmt->bindValue(':role', 'college_staff', PDO::PARAM_STR);
        $stmt->execute();                                           // Step 4

        return (bool) $stmt->fetchColumn();
    }

    // UPDATE: assign a request to a staff member.
    // A Submitted complaint becomes "Assigned"; suggestions keep their status
    // because "Assigned" is not one of the suggestion statuses.
    public function assign(string $type, int $requestId, int $staffId): bool
    {
        if (!$this->isActiveStaff($staffId)) {
            throw new InvalidArgumentException('Invalid staff member.');
        }

        $table = RequestType::table($type);
        $idCol = RequestType::idColumn($type);
        $status = $type === RequestType::COMPLAINT
            ? ", Status = CASE WHEN Status = 'Submitted' THEN 'Assigned' ELSE Status END"
            : '';

        $stmt = $this->pdo->prepare(
            "UPDATE $table SET AssignedStaffID = :staff, UpdatedAt = CURRENT_TIMESTAMP $status
             WHERE $idCol = :id"
        );                                                      // Step 2
        $stmt->bindValue(':staff', $staffId, PDO::PARAM_INT);   // Step 3
        $stmt->bindValue(':id', $requestId, PDO::PARAM_INT);
        $stmt->execute();                                       // Step 4

        return $stmt->rowCount() > 0;
    }
}
