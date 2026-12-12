<?php
/*
 * Analytics class
 * ----------------------------------------------------------------------
 * Read-only reporting queries for the administrator dashboard,
 * the View Reports page and the staff statistics.
 * Times are returned in minutes; the front end formats them.
 */
class Analytics extends Model
{
    // Totals shown as dashboard cards.
    public function counts(): array
    {
        return [
            'students' => $this->count("SELECT COUNT(*) FROM USERS WHERE Role = 'student'"),
            'staff' => $this->count("SELECT COUNT(*) FROM USERS WHERE Role = 'college_staff'"),
            'categories' => $this->count('SELECT COUNT(*) FROM CATEGORIES'),
            'complaints' => $this->count('SELECT COUNT(*) FROM COMPLAINTS'),
            'suggestions' => $this->count('SELECT COUNT(*) FROM SUGGESTIONS'),
            'openComplaints' => $this->count("SELECT COUNT(*) FROM COMPLAINTS WHERE Status NOT IN ('Resolved','Closed')"),
            'resolvedComplaints' => $this->count("SELECT COUNT(*) FROM COMPLAINTS WHERE Status IN ('Resolved','Closed')"),
            'openSuggestions' => $this->count("SELECT COUNT(*) FROM SUGGESTIONS WHERE Status IN ('Submitted','Under Review')"),
        ];
    }

    // Average time from complaint creation to the first staff response.
    public function avgResponseMinutes(?int $staffId = null): ?float
    {
        $sql = 'SELECT AVG(TIMESTAMPDIFF(MINUTE, c.CreatedAt, fr.FirstResponse))
                FROM COMPLAINTS c
                JOIN (SELECT ComplaintID, MIN(CreatedAt) AS FirstResponse
                      FROM RESPONSES WHERE ComplaintID IS NOT NULL GROUP BY ComplaintID) fr
                  ON fr.ComplaintID = c.ComplaintID
                WHERE 1 = 1';
        return $this->average($sql, $staffId);
    }

    // Average time from complaint creation to resolution.
    public function avgResolutionMinutes(?int $staffId = null): ?float
    {
        $sql = 'SELECT AVG(TIMESTAMPDIFF(MINUTE, c.CreatedAt, c.ResolvedAt))
                FROM COMPLAINTS c
                WHERE c.ResolvedAt IS NOT NULL';
        return $this->average($sql, $staffId);
    }

    public function requestsByCategory(): array
    {
        return $this->labelRows(
            'SELECT cat.CategoryName AS label, COUNT(x.RequestID) AS total
             FROM CATEGORIES cat
             LEFT JOIN (SELECT CategoryID, ComplaintID AS RequestID FROM COMPLAINTS
                        UNION ALL
                        SELECT CategoryID, SuggestionID FROM SUGGESTIONS) x
               ON x.CategoryID = cat.CategoryID
             GROUP BY cat.CategoryID, cat.CategoryName
             ORDER BY total DESC, cat.CategoryName'
        );
    }

    public function requestsByStatus(): array
    {
        return [
            'complaints' => $this->labelRows('SELECT Status AS label, COUNT(*) AS total FROM COMPLAINTS GROUP BY Status'),
            'suggestions' => $this->labelRows('SELECT Status AS label, COUNT(*) AS total FROM SUGGESTIONS GROUP BY Status'),
        ];
    }

    public function complaintsByPriority(): array
    {
        return $this->labelRows('SELECT Priority AS label, COUNT(*) AS total FROM COMPLAINTS GROUP BY Priority');
    }

    // Requests (complaints + suggestions) per month for the last $months months.
    // Months with no requests are returned with total 0, so the line chart has no gaps.
    public function requestsOverTime(int $months = 6): array
    {
        $first = new DateTimeImmutable('first day of this month');
        $from = $first->modify('-' . ($months - 1) . ' months');

        $stmt = $this->pdo->prepare(
            "SELECT DATE_FORMAT(CreatedAt, '%Y-%m') AS label, COUNT(*) AS total
             FROM (SELECT CreatedAt FROM COMPLAINTS WHERE CreatedAt >= :from1
                   UNION ALL
                   SELECT CreatedAt FROM SUGGESTIONS WHERE CreatedAt >= :from2) x
             GROUP BY label"
        );                                                                         // Step 2
        $stmt->bindValue(':from1', $from->format('Y-m-d 00:00:00'), PDO::PARAM_STR);  // Step 3
        $stmt->bindValue(':from2', $from->format('Y-m-d 00:00:00'), PDO::PARAM_STR);
        $stmt->execute();                                                          // Step 4

        $found = [];
        foreach ($stmt->fetchAll() as $row) {
            $found[$row['label']] = (int) $row['total'];
        }

        $result = [];
        for ($i = 0; $i < $months; $i++) {
            $key = $from->modify("+$i months")->format('Y-m');
            $result[] = ['label' => $key, 'total' => $found[$key] ?? 0];
        }
        return $result;
    }

    // Staff performance: assigned and resolved requests per staff member.
    public function staffWorkload(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.UserID, u.Name,
                    (SELECT COUNT(*) FROM COMPLAINTS c WHERE c.AssignedStaffID = u.UserID) AS complaints,
                    (SELECT COUNT(*) FROM SUGGESTIONS s WHERE s.AssignedStaffID = u.UserID) AS suggestions,
                    (SELECT COUNT(*) FROM COMPLAINTS c WHERE c.AssignedStaffID = u.UserID
                        AND c.Status IN ('Resolved','Closed')) AS resolved
             FROM USERS u
             WHERE u.Role = :role
             ORDER BY u.Name"
        );                                                          // Step 2
        $stmt->bindValue(':role', 'college_staff', PDO::PARAM_STR); // Step 3
        $stmt->execute();                                           // Step 4

        return array_map(fn (array $r): array => [
            'id' => (int) $r['UserID'],
            'name' => $r['Name'],
            'complaints' => (int) $r['complaints'],
            'suggestions' => (int) $r['suggestions'],
            'resolved' => (int) $r['resolved'],
        ], $stmt->fetchAll());
    }

    // ---- private helpers ------------------------------------------------

    // Runs a COUNT(*) query that has no user values (Step 3 not needed).
    private function count(string $sql): int
    {
        $stmt = $this->pdo->prepare($sql);   // Step 2
        $stmt->execute();                    // Step 4
        return (int) $stmt->fetchColumn();
    }

    // Average for all staff, or only for one staff member.
    private function average(string $sql, ?int $staffId): ?float
    {
        if ($staffId !== null) {
            $sql .= ' AND c.AssignedStaffID = :staff';
        }

        $stmt = $this->pdo->prepare($sql);                         // Step 2
        if ($staffId !== null) {
            $stmt->bindValue(':staff', $staffId, PDO::PARAM_INT);  // Step 3
        }
        $stmt->execute();                                          // Step 4

        $value = $stmt->fetchColumn();
        return $value === null || $value === false ? null : round((float) $value, 1);
    }

    // Runs a "label / total" grouping query.
    private function labelRows(string $sql): array
    {
        $stmt = $this->pdo->prepare($sql);   // Step 2
        $stmt->execute();                    // Step 4

        return array_map(
            fn (array $r): array => ['label' => $r['label'], 'total' => (int) $r['total']],
            $stmt->fetchAll()
        );
    }
}
