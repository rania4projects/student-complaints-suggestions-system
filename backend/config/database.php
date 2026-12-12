<?php
/* PDO Step 1: creates the shared PDO connection ($pdo) used by the endpoint. */
$database = new Database();
$pdo = $database->connect();
