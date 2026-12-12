<?php
/*
 * Database class
 * ----------------------------------------------------------------------
 * PDO STEP 1 - CONNECT.
 * Creates one PDO connection to MySQL and shares it with every model.
 *
 * Every database method in the models then follows the same four steps:
 *   Step 1  Connect  : $this->pdo  (the connection created here)
 *   Step 2  Prepare  : $stmt = $this->pdo->prepare('... :param ...');
 *   Step 3  Bind     : $stmt->bindValue(':param', $value, PDO::PARAM_...);
 *   Step 4  Execute  : $stmt->execute();  then fetch()/fetchAll()/rowCount()
 */
class Database
{
    private string $host = '127.0.0.1';
    private string $database = 'student_feedback';
    private string $username = 'root';
    private string $password = '';

    // One shared connection for the whole request (static = belongs to the class).
    private static ?PDO $connection = null;

    public function connect(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $dsn = "mysql:host={$this->host};dbname={$this->database};charset=utf8mb4";

        try {
            // PDO Step 1: open the connection.
            self::$connection = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,       // errors become exceptions
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // rows as associative arrays
                PDO::ATTR_EMULATE_PREPARES => false,               // real prepared statements
            ]);
            return self::$connection;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
            exit;
        }
    }
}
