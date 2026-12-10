<?php

require_once __DIR__ . '/pdo.php';

if (!defined('MYSQLI_ASSOC')) { define('MYSQLI_ASSOC', 1); }

class DentStmt
{
    public $error = '';
    public $insert_id = 0;
    public $num_rows = 0;
    private $pdo;
    private $sql;
    private $params = [];
    private $st = null;
    private $out = [];
    private $rows = null;

    public function __construct(PDO $pdo, string $sql)
    {
        $this->pdo = $pdo;
        $this->sql = $sql;
    }

    public function bind_param(string $types, &...$vars): bool
    {
        $this->params = [];
        foreach ($vars as $i => &$v) {
            $this->params[$i] = &$v;
        }
        return true;
    }

    public function bind_result(&...$vars): bool
    {
        $this->out = [];
        foreach ($vars as $i => &$v) {
            $this->out[$i] = &$v;
        }
        return true;
    }

    public function execute(): bool
    {
        $sql = $this->sql;
        $isInsert = (bool) preg_match('/^\s*INSERT\s+INTO\s+(\w+)/i', $sql, $m);
        if ($isInsert && !preg_match('/\sRETURNING\s/i', $sql)) {
            $pk = ['users' => 'user_id', 'appointments' => 'appointment_id'][strtolower($m[1])] ?? 'id';
            $sql .= ' RETURNING ' . $pk;                 // Postgres' way of asking for insert_id
        }
        try {
            $this->st = $this->pdo->prepare($sql);
            $this->st->execute(array_values($this->params));
            $this->rows = $this->st->columnCount() > 0 ? $this->st->fetchAll(PDO::FETCH_NUM) : [];
            $this->num_rows = count($this->rows);
            if ($isInsert && $this->rows) {
                $this->insert_id = (int) $this->rows[0][0];
            }
            return true;
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    public function store_result(): bool
    {
        return true;                                      // execute() already loaded the rows
    }

    public function fetch()
    {
        if (!$this->rows) {
            return null;
        }
        $row = array_shift($this->rows);
        foreach ($this->out as $i => &$ref) {
            $ref = $row[$i] ?? null;
        }
        return true;
    }

    public function close(): bool
    {
        $this->rows = null;
        return true;
    }
}

class DentConn
{
    public $connect_error = null;
    public $error = '';
    private $pdo;

    public function __construct()
    {
        try {
            $this->pdo = db();
        } catch (Throwable $e) {
            $this->connect_error = $e->getMessage();
        }
    }

    public function prepare(string $sql)
    {
        if (!$this->pdo) {
            $this->error = (string) $this->connect_error;
            return false;
        }
        return new DentStmt($this->pdo, $sql);
    }

    public function close(): bool
    {
        return true;                                      // the PDO connection is shared and closes with the request
    }
}

$conn = new DentConn();
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
