<?php
/*
 * Response class
 * ----------------------------------------------------------------------
 * Staff replies to complaints and suggestions. One RESPONSES table serves
 * both request types, so every row must belong to exactly one request:
 * ComplaintID or SuggestionID, never both and never neither.
 */
class Response extends Model
{
    // CREATE
    public function create(int $staffId, ?int $complaintId, ?int $suggestionId, string $message): int
    {
        if (($complaintId === null) === ($suggestionId === null)) {
            throw new InvalidArgumentException('A response must belong to exactly one request.');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO RESPONSES (ComplaintID, SuggestionID, StaffID, Message)
             VALUES (:complaint, :suggestion, :staff, :message)'
        );                                                                                         // Step 2
        $stmt->bindValue(':complaint', $complaintId, $complaintId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);  // Step 3
        $stmt->bindValue(':suggestion', $suggestionId, $suggestionId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':staff', $staffId, PDO::PARAM_INT);
        $stmt->bindValue(':message', $message, PDO::PARAM_STR);
        $stmt->execute();                                                                          // Step 4

        return (int) $this->pdo->lastInsertId();
    }

    // READ: all replies to one request (oldest first).
    public function findForRequest(string $type, int $requestId): array
    {
        $idCol = RequestType::idColumn($type);

        $stmt = $this->pdo->prepare(
            "SELECT r.ResponseID, r.Message, r.CreatedAt, u.Name AS StaffName
             FROM RESPONSES r
             INNER JOIN USERS u ON u.UserID = r.StaffID
             WHERE r.$idCol = :id
             ORDER BY r.CreatedAt ASC, r.ResponseID ASC"
        );                                                     // Step 2
        $stmt->bindValue(':id', $requestId, PDO::PARAM_INT);   // Step 3
        $stmt->execute();                                      // Step 4

        return $stmt->fetchAll();
    }

    // READ: every reply to any request of one student (View Responses page, newest first).
    public function findForStudent(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.ResponseID, r.Message, r.CreatedAt, u.Name AS StaffName,
                    'complaint' AS type, c.ComplaintID AS requestId, c.Title AS title
             FROM RESPONSES r
             INNER JOIN COMPLAINTS c ON c.ComplaintID = r.ComplaintID
             INNER JOIN USERS u ON u.UserID = r.StaffID
             WHERE c.StudentID = :student1
             UNION ALL
             SELECT r.ResponseID, r.Message, r.CreatedAt, u.Name AS StaffName,
                    'suggestion' AS type, s.SuggestionID AS requestId, s.Title AS title
             FROM RESPONSES r
             INNER JOIN SUGGESTIONS s ON s.SuggestionID = r.SuggestionID
             INNER JOIN USERS u ON u.UserID = r.StaffID
             WHERE s.StudentID = :student2
             ORDER BY CreatedAt DESC, ResponseID DESC"
        );                                                           // Step 2
        $stmt->bindValue(':student1', $studentId, PDO::PARAM_INT);   // Step 3
        $stmt->bindValue(':student2', $studentId, PDO::PARAM_INT);
        $stmt->execute();                                            // Step 4

        return $stmt->fetchAll();
    }
}
