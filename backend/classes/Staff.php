<?php
/*
 * Staff class extends User.
 * ----------------------------------------------------------------------
 * The college staff workflow: see assigned requests, change priority
 * and status, reply to students, and see personal statistics.
 * Every query checks AssignedStaffID, so staff only touch their own requests.
 */
class Staff extends User
{
    public function getRoleLabel(): string
    {
        return 'College Staff';
    }

    // READ: complaints and suggestions assigned to this staff member.
    public function assignedRequests(int $staffId): array
    {
        // PDO Step 2: prepare
        $complaints = $this->pdo->prepare(
            "SELECT c.ComplaintID AS id, 'complaint' AS type, c.Title AS title, c.Description AS description,
                    c.Priority AS priority, c.Status AS status, c.CreatedAt AS createdAt,
                    c.UpdatedAt AS updatedAt, cat.CategoryName AS category, u.Name AS studentName, u.StudentNumber AS studentNumber
             FROM COMPLAINTS c
             JOIN CATEGORIES cat ON cat.CategoryID = c.CategoryID
             JOIN USERS u ON u.UserID = c.StudentID
             WHERE c.AssignedStaffID = :staff
             ORDER BY c.CreatedAt DESC"
        );
        $complaints->bindValue(':staff', $staffId, PDO::PARAM_INT);  // Step 3: bind
        $complaints->execute();                                     // Step 4: execute

        $suggestions = $this->pdo->prepare(
            "SELECT s.SuggestionID AS id, 'suggestion' AS type, s.Title AS title, s.Description AS description,
                    NULL AS priority, s.Status AS status, s.CreatedAt AS createdAt, s.UpdatedAt AS updatedAt,
                    cat.CategoryName AS category, u.Name AS studentName, u.StudentNumber AS studentNumber
             FROM SUGGESTIONS s
             JOIN CATEGORIES cat ON cat.CategoryID = s.CategoryID
             JOIN USERS u ON u.UserID = s.StudentID
             WHERE s.AssignedStaffID = :staff
             ORDER BY s.CreatedAt DESC"
        );                                                           // Step 2
        $suggestions->bindValue(':staff', $staffId, PDO::PARAM_INT); // Step 3
        $suggestions->execute();                                     // Step 4

        return ['complaints' => $complaints->fetchAll(), 'suggestions' => $suggestions->fetchAll()];
    }

    // READ: one assigned request (used by the Manage Request page), or null.
    public function findAssigned(int $staffId, string $type, int $requestId): ?array
    {
        $table = RequestType::table($type);
        $idCol = RequestType::idColumn($type);
        $priority = $type === RequestType::COMPLAINT ? 'r.Priority' : 'NULL';

        $stmt = $this->pdo->prepare(
            "SELECT r.$idCol AS id, :type AS type, r.Title AS title, r.Description AS description,
                    $priority AS priority, r.Status AS status, r.CreatedAt AS createdAt,
                    cat.CategoryName AS category, u.Name AS studentName, u.StudentNumber AS studentNumber
             FROM $table r
             JOIN CATEGORIES cat ON cat.CategoryID = r.CategoryID
             JOIN USERS u ON u.UserID = r.StudentID
             WHERE r.$idCol = :id AND r.AssignedStaffID = :staff
             LIMIT 1"
        );                                                     // Step 2
        $stmt->bindValue(':type', $type, PDO::PARAM_STR);      // Step 3
        $stmt->bindValue(':id', $requestId, PDO::PARAM_INT);
        $stmt->bindValue(':staff', $staffId, PDO::PARAM_INT);
        $stmt->execute();                                      // Step 4

        $item = $stmt->fetch();
        return $item ?: null;
    }

    // UPDATE: change the priority of a complaint assigned to this staff member.
    public function updatePriority(int $staffId, int $complaintId, string $priority): bool
    {
        if (!in_array($priority, RequestType::PRIORITIES, true)) {
            throw new InvalidArgumentException('Invalid priority.');
        }
        if ($this->findAssigned($staffId, RequestType::COMPLAINT, $complaintId) === null) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE COMPLAINTS SET Priority = :priority, UpdatedAt = CURRENT_TIMESTAMP
             WHERE ComplaintID = :id AND AssignedStaffID = :staff'
        );                                                          // Step 2
        $stmt->bindValue(':priority', $priority, PDO::PARAM_STR);   // Step 3
        $stmt->bindValue(':id', $complaintId, PDO::PARAM_INT);
        $stmt->bindValue(':staff', $staffId, PDO::PARAM_INT);
        $stmt->execute();                                           // Step 4

        return true;
    }

    // UPDATE: change the status of an assigned request.
    // A request cannot go back to "Submitted": that status means "not reviewed yet"
    // and would let the student edit or delete it again.
    public function updateStatus(int $staffId, string $type, int $requestId, string $status): bool
    {
        if (!in_array($status, RequestType::statuses($type), true) || $status === 'Submitted') {
            throw new InvalidArgumentException('Invalid status.');
        }
        if ($this->findAssigned($staffId, $type, $requestId) === null) {
            return false;
        }

        $table = RequestType::table($type);
        $idCol = RequestType::idColumn($type);
        $resolvedAt = '';
        if ($type === RequestType::COMPLAINT) {
            // ResolvedAt is stored once, the first time the complaint is resolved or closed.
            $resolvedAt = ", ResolvedAt = CASE WHEN :resolved IN ('Resolved','Closed')
                              THEN COALESCE(ResolvedAt, CURRENT_TIMESTAMP) ELSE ResolvedAt END";
        }

        $stmt = $this->pdo->prepare(
            "UPDATE $table SET Status = :status, UpdatedAt = CURRENT_TIMESTAMP $resolvedAt
             WHERE $idCol = :id AND AssignedStaffID = :staff"
        );                                                       // Step 2
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);    // Step 3
        if ($type === RequestType::COMPLAINT) {
            $stmt->bindValue(':resolved', $status, PDO::PARAM_STR);
        }
        $stmt->bindValue(':id', $requestId, PDO::PARAM_INT);
        $stmt->bindValue(':staff', $staffId, PDO::PARAM_INT);
        $stmt->execute();                                        // Step 4

        return true;
    }

    // CREATE: reply to an assigned request. Response stores the message.
    public function respond(int $staffId, string $type, int $requestId, string $message): bool
    {
        if ($this->findAssigned($staffId, $type, $requestId) === null) {
            return false;
        }

        $response = new Response($this->pdo);
        $response->create(
            $staffId,
            $type === RequestType::COMPLAINT ? $requestId : null,
            $type === RequestType::SUGGESTION ? $requestId : null,
            $message
        );
        return true;
    }

    // READ: workload and response/resolution time for this staff member.
    public function stats(int $staffId): array
    {
        $analytics = new Analytics($this->pdo);

        return [
            'assignedComplaints' => $this->countForStaff(
                'SELECT COUNT(*) FROM COMPLAINTS WHERE AssignedStaffID = :staff', $staffId),
            'assignedSuggestions' => $this->countForStaff(
                'SELECT COUNT(*) FROM SUGGESTIONS WHERE AssignedStaffID = :staff', $staffId),
            'openComplaints' => $this->countForStaff(
                "SELECT COUNT(*) FROM COMPLAINTS WHERE AssignedStaffID = :staff AND Status NOT IN ('Resolved','Closed')", $staffId),
            'resolvedComplaints' => $this->countForStaff(
                "SELECT COUNT(*) FROM COMPLAINTS WHERE AssignedStaffID = :staff AND Status IN ('Resolved','Closed')", $staffId),
            'avgResponseMinutes' => $analytics->avgResponseMinutes($staffId),
            'avgResolutionMinutes' => $analytics->avgResolutionMinutes($staffId),
        ];
    }

    private function countForStaff(string $sql, int $staffId): int
    {
        $stmt = $this->pdo->prepare($sql);                     // Step 2
        $stmt->bindValue(':staff', $staffId, PDO::PARAM_INT);  // Step 3
        $stmt->execute();                                      // Step 4
        return (int) $stmt->fetchColumn();
    }
}
