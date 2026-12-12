<?php
/*
 * Suggestion class
 * ----------------------------------------------------------------------
 * CRUD for a student's suggestions. Same ownership rules as Complaint:
 * every query checks StudentID, and edit/delete only while Submitted.
 */
class Suggestion extends Model
{
    // CREATE: insert a new suggestion with status Submitted.
    public function create(int $studentId, int $categoryId, string $title, string $description): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO SUGGESTIONS (StudentID, CategoryID, Title, Description, Status)
             VALUES (:student, :category, :title, :description, :status)'
        );                                                               // Step 2
        $stmt->bindValue(':student', $studentId, PDO::PARAM_INT);        // Step 3
        $stmt->bindValue(':category', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':title', $title, PDO::PARAM_STR);
        $stmt->bindValue(':description', $description, PDO::PARAM_STR);
        $stmt->bindValue(':status', 'Submitted', PDO::PARAM_STR);
        $stmt->execute();                                                // Step 4

        return (int) $this->pdo->lastInsertId();
    }

    // READ: all suggestions of the logged-in student.
    public function findByStudent(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.SuggestionID, s.Title, s.Description, s.Status,
                    s.CreatedAt, s.UpdatedAt, s.CategoryID, c.CategoryName
             FROM SUGGESTIONS s
             INNER JOIN CATEGORIES c ON c.CategoryID = s.CategoryID
             WHERE s.StudentID = :student
             ORDER BY s.CreatedAt DESC'
        );                                                         // Step 2
        $stmt->bindValue(':student', $studentId, PDO::PARAM_INT);  // Step 3
        $stmt->execute();                                          // Step 4

        return $stmt->fetchAll();
    }

    // READ: one suggestion, only if it belongs to this student.
    public function findOwned(int $suggestionId, int $studentId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.SuggestionID, s.Title, s.Description, s.Status,
                    s.CreatedAt, s.UpdatedAt, s.CategoryID, c.CategoryName
             FROM SUGGESTIONS s
             INNER JOIN CATEGORIES c ON c.CategoryID = s.CategoryID
             WHERE s.SuggestionID = :id AND s.StudentID = :student
             LIMIT 1'
        );                                                         // Step 2
        $stmt->bindValue(':id', $suggestionId, PDO::PARAM_INT);    // Step 3
        $stmt->bindValue(':student', $studentId, PDO::PARAM_INT);
        $stmt->execute();                                          // Step 4

        $item = $stmt->fetch();
        return $item ?: null;
    }

    // UPDATE: the student edits their own suggestion while it is still Submitted.
    public function updateOwned(int $suggestionId, int $studentId, string $title, string $description, int $categoryId): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE SUGGESTIONS
             SET Title = :title, Description = :description, CategoryID = :category, UpdatedAt = CURRENT_TIMESTAMP
             WHERE SuggestionID = :id AND StudentID = :student AND Status = 'Submitted'"
        );                                                               // Step 2
        $stmt->bindValue(':title', $title, PDO::PARAM_STR);              // Step 3
        $stmt->bindValue(':description', $description, PDO::PARAM_STR);
        $stmt->bindValue(':category', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $suggestionId, PDO::PARAM_INT);
        $stmt->bindValue(':student', $studentId, PDO::PARAM_INT);
        $stmt->execute();                                                // Step 4

        return $stmt->rowCount() > 0;
    }

    // DELETE: the student removes their own suggestion while it is still Submitted.
    public function deleteOwned(int $suggestionId, int $studentId): bool
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM SUGGESTIONS
             WHERE SuggestionID = :id AND StudentID = :student AND Status = 'Submitted'"
        );                                                         // Step 2
        $stmt->bindValue(':id', $suggestionId, PDO::PARAM_INT);    // Step 3
        $stmt->bindValue(':student', $studentId, PDO::PARAM_INT);
        $stmt->execute();                                          // Step 4

        return $stmt->rowCount() > 0;
    }
}
