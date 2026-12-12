<?php
/*
 * Model class (abstract)
 * ----------------------------------------------------------------------
 * Parent of every class that works with the database.
 * It stores the PDO connection (PDO Step 1) so each child class
 * only prepares, binds and executes its own statements.
 *
 * abstract  = it cannot be created with "new Model"; only child classes can.
 * protected = child classes can use $this->pdo, outside code cannot.
 */
abstract class Model
{
    public function __construct(protected PDO $pdo)
    {
    }
}
