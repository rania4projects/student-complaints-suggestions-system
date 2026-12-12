<?php
/*
 * Student class extends User.
 * Inherits every account method, overrides getRoleLabel(),
 * and adds the open-request count used by the "max open requests" setting.
 */
class Student extends User
{
    public function getRoleLabel(): string
    {
        return 'Student';
    }

    // READ: complaints and suggestions of this student that are still open.
    public function openRequestCount(int $studentId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT (SELECT COUNT(*) FROM COMPLAINTS
                     WHERE StudentID = :s1 AND Status NOT IN ('Resolved','Closed'))
                  + (SELECT COUNT(*) FROM SUGGESTIONS
                     WHERE StudentID = :s2 AND Status IN ('Submitted','Under Review'))"
        );                                                   // Step 2
        $stmt->bindValue(':s1', $studentId, PDO::PARAM_INT); // Step 3
        $stmt->bindValue(':s2', $studentId, PDO::PARAM_INT);
        $stmt->execute();                                    // Step 4

        return (int) $stmt->fetchColumn();
    }

    // True when the "max open requests" setting allows one more request.
    public function canSubmitMore(int $studentId, int $maxOpen): bool
    {
        return $maxOpen === 0 || $this->openRequestCount($studentId) < $maxOpen;
    }
}
