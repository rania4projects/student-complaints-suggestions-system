<?php
/*
 * Category class
 * CRUD for request categories. Only the administrator creates, edits or
 * deletes categories; students choose one of the existing categories.
 */
class Category extends Model
{
    // READ
    public function all(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT CategoryID, CategoryName, Description FROM CATEGORIES ORDER BY CategoryName'
        );                  // Step 2 (no values to bind: Step 3 is not needed)
        $stmt->execute();   // Step 4
        return $stmt->fetchAll();
    }

    // CREATE (throws PDOException when the name already exists)
    public function create(string $name, ?string $description): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO CATEGORIES (CategoryName, Description) VALUES (:name, :description)'
        );                                                          // Step 2
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);           // Step 3
        $stmt->bindValue(':description', $description, $description === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->execute();                                           // Step 4

        return (int) $this->pdo->lastInsertId();
    }

    // UPDATE (throws PDOException when the new name already exists)
    public function update(int $id, string $name, ?string $description): bool
    {
        if (!$this->exists($id)) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE CATEGORIES SET CategoryName = :name, Description = :description WHERE CategoryID = :id'
        );                                                          // Step 2
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);           // Step 3
        $stmt->bindValue(':description', $description, $description === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();                                           // Step 4

        return true;
    }

    public function exists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM CATEGORIES WHERE CategoryID = :id');  // Step 2
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);                                    // Step 3
        $stmt->execute();                                                                // Step 4
        return (bool) $stmt->fetchColumn();
    }

    // Number of complaints and suggestions that use this category.
    public function usageCount(int $id): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT (SELECT COUNT(*) FROM COMPLAINTS WHERE CategoryID = :c1)
                  + (SELECT COUNT(*) FROM SUGGESTIONS WHERE CategoryID = :c2)'
        );                                              // Step 2
        $stmt->bindValue(':c1', $id, PDO::PARAM_INT);   // Step 3
        $stmt->bindValue(':c2', $id, PDO::PARAM_INT);
        $stmt->execute();                               // Step 4
        return (int) $stmt->fetchColumn();
    }

    // DELETE: only categories that no request uses.
    public function delete(int $id): bool
    {
        if ($this->usageCount($id) > 0) {
            return false;
        }

        $stmt = $this->pdo->prepare('DELETE FROM CATEGORIES WHERE CategoryID = :id');  // Step 2
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);                                  // Step 3
        $stmt->execute();                                                              // Step 4
        return $stmt->rowCount() > 0;
    }
}
