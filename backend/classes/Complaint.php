<?php
/*
 * Complaint class
 * ----------------------------------------------------------------------
 * CRUD and rating for a student's complaints.
 * Every query also checks StudentID, so a student can only read or
 * change their own complaints. Edit and delete are allowed only while
 * the status is still "Submitted".
 */
class Complaint extends Model
{
    // CREATE: insert a new complaint with status Submitted.
    public function create(int $studentId, int $categoryId, string $title, string $description, string $priority): int
    {
        // PDO Step 2: prepare
        $stmt = $this->pdo->prepare(
            'INSERT INTO COMPLAINTS (StudentID, CategoryID, Title, Description, Priority, Status)
             VALUES (:student, :category, :title, :description, :priority, :status)'
        );
        // PDO Step 3: bind
        $stmt->bindValue(':student', $studentId, PDO::PARAM_INT);
        $stmt->bindValue(':category', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':title', $title, PDO::PARAM_STR);
        $stmt->bindValue(':description', $description, PDO::PARAM_STR);
        $stmt->bindValue(':priority', $priority, PDO::PARAM_STR);
        $stmt->bindValue(':status', 'Submitted', PDO::PARAM_STR);
        // PDO Step 4: execute
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    // READ: all complaints of the logged-in student.
    public function findByStudent(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.ComplaintID, c.Title, c.Description, c.Priority, c.Status,
                    c.CreatedAt, c.UpdatedAt, c.ResolvedAt, c.CategoryID, cat.CategoryName
             FROM COMPLAINTS c
             INNER JOIN CATEGORIES cat ON cat.CategoryID = c.CategoryID
             WHERE c.StudentID = :student
             ORDER BY c.CreatedAt DESC'
        );                                                         // Step 2
        $stmt->bindValue(':student', $studentId, PDO::PARAM_INT);  // Step 3
        $stmt->execute();                                          // Step 4

        return $stmt->fetchAll();
    }

    // READ: one complaint, only if it belongs to this student.
    public function findOwned(int $complaintId, int $studentId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.ComplaintID, c.Title, c.Description, c.Priority, c.Status,
                    c.CreatedAt, c.UpdatedAt, c.ResolvedAt, c.CategoryID, cat.CategoryName
             FROM COMPLAINTS c
             INNER JOIN CATEGORIES cat ON cat.CategoryID = c.CategoryID
             WHERE c.ComplaintID = :id AND c.StudentID = :student
             LIMIT 1'
        );                                                         // Step 2
        $stmt->bindValue(':id', $complaintId, PDO::PARAM_INT);     // Step 3
        $stmt->bindValue(':student', $studentId, PDO::PARAM_INT);
        $stmt->execute();                                          // Step 4

        $item = $stmt->fetch();
        return $item ?: null;
    }

    // UPDATE: the student edits their own complaint while it is still Submitted.
    public function updateOwned(int $complaintId, int $studentId, string $title, string $description, int $categoryId): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE COMPLAINTS
             SET Title = :title, Description = :description, CategoryID = :category, UpdatedAt = CURRENT_TIMESTAMP
             WHERE ComplaintID = :id AND StudentID = :student AND Status = 'Submitted'"
        );                                                              // Step 2
        $stmt->bindValue(':title', $title, PDO::PARAM_STR);             // Step 3
        $stmt->bindValue(':description', $description, PDO::PARAM_STR);
        $stmt->bindValue(':category', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $complaintId, PDO::PARAM_INT);
        $stmt->bindValue(':student', $studentId, PDO::PARAM_INT);
        $stmt->execute();                                               // Step 4

        return $stmt->rowCount() > 0;
    }

    // DELETE: the student removes their own complaint while it is still Submitted.
    public function deleteOwned(int $complaintId, int $studentId): bool
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM COMPLAINTS
             WHERE ComplaintID = :id AND StudentID = :student AND Status = 'Submitted'"
        );                                                         // Step 2
        $stmt->bindValue(':id', $complaintId, PDO::PARAM_INT);     // Step 3
        $stmt->bindValue(':student', $studentId, PDO::PARAM_INT);
        $stmt->execute();                                          // Step 4

        return $stmt->rowCount() > 0;
    }

    // READ: the student's rating of a complaint, if one exists.
    public function findRating(int $complaintId, int $studentId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT RatingID, Rating, Comment, CreatedAt
             FROM RATINGS
             WHERE ComplaintID = :complaint AND StudentID = :student
             LIMIT 1'
        );                                                             // Step 2
        $stmt->bindValue(':complaint', $complaintId, PDO::PARAM_INT);  // Step 3
        $stmt->bindValue(':student', $studentId, PDO::PARAM_INT);
        $stmt->execute();                                              // Step 4

        $rating = $stmt->fetch();
        return $rating ?: null;
    }

    // CREATE/UPDATE: one rating per student complaint, only after it is Resolved or Closed.
    public function saveRating(int $complaintId, int $studentId, int $rating, string $comment): bool
    {
        $complaint = $this->findOwned($complaintId, $studentId);
        if ($complaint === null || !in_array($complaint['Status'], ['Resolved', 'Closed'], true)) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO RATINGS (ComplaintID, StudentID, Rating, Comment)
             VALUES (:complaint, :student, :rating, :comment)
             ON DUPLICATE KEY UPDATE Rating = VALUES(Rating), Comment = VALUES(Comment)'
        );                                                             // Step 2
        $stmt->bindValue(':complaint', $complaintId, PDO::PARAM_INT);  // Step 3
        $stmt->bindValue(':student', $studentId, PDO::PARAM_INT);
        $stmt->bindValue(':rating', $rating, PDO::PARAM_INT);
        $stmt->bindValue(':comment', $comment !== '' ? $comment : null, $comment !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->execute();                                              // Step 4

        return true;
    }
}
