<?php
// includes/pdo.php - PDO connection to Supabase Postgres (prepared statements everywhere).
require_once __DIR__ . '/config.php';

/**
 * PDO that also understands the one MySQL idiom still used by the Forgot Password page,
 * DATE_ADD(NOW(), INTERVAL n HOUR), so that page keeps working unchanged.
 */
class DentPDO extends PDO
{
    #[\ReturnTypeWillChange]
    public function prepare($query, $options = [])
    {
        return parent::prepare(self::legacy($query), $options);
    }

    #[\ReturnTypeWillChange]
    public function query($query, $fetchMode = null, ...$args)
    {
        $query = self::legacy($query);
        return $fetchMode === null ? parent::query($query) : parent::query($query, $fetchMode, ...$args);
    }

    public static function legacy(string $sql): string
    {
        return preg_replace(
            '/DATE_ADD\(\s*NOW\(\)\s*,\s*INTERVAL\s+(\d+)\s+(SECOND|MINUTE|HOUR|DAY)S?\s*\)/i',
            "(NOW() + INTERVAL '$1 $2')",
            $sql
        );
    }
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        if (DB_HOST === '' || DB_USER === '') {
            throw new RuntimeException('Database is not configured. Set DB_HOST, DB_USER and DB_PASS (see DEPLOY.md).');
        }
        $pdo = new DentPDO(
            'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';sslmode=' . DB_SSLMODE,
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Supabase's transaction pooler (port 6543) cannot keep server-side prepared statements.
                PDO::ATTR_EMULATE_PREPARES   => true,
                PDO::ATTR_TIMEOUT            => 10,
            ]
        );
        $pdo->exec("SET TIME ZONE 'Asia/Manila'");   // NOW() and CURRENT_DATE follow the clinic's clock, like PHP
    }
    return $pdo;
}


/**
 * Tells the audit triggers (trg_appointments_after_insert / _update) WHO is making the change.
 * MySQL did this with  SET @current_user_id = ?  - in Postgres it is a setting that lasts until the
 * end of the CURRENT TRANSACTION, so call this after beginTransaction() and before the INSERT/UPDATE/CALL.
 */
function db_set_actor(PDO $pdo, ?int $userId): void
{
    $pdo->prepare("SELECT set_config('app.current_user_id', ?, true)")->execute([$userId === null ? '' : (string)$userId]);
}

/**
 * True when the error is one of our RAISE EXCEPTION messages from sp_book_appointment
 * (MySQL: error 1644 / SQLSTATE 45000, Postgres: SQLSTATE P0001).
 */
function db_is_booking_rule_error(Throwable $e): bool
{
    return $e instanceof PDOException && (($e->errorInfo[0] ?? '') === 'P0001' || $e->getCode() === 'P0001');
}

/** The plain message of a RAISE EXCEPTION, without Postgres' "ERROR:" prefix and CONTEXT lines. */
function db_exception_message(PDOException $e): string
{
    $raw = (string)($e->errorInfo[2] ?? $e->getMessage());
    $raw = preg_replace('/^.*?ERROR:\s*/s', '', $raw);
    return trim(strtok($raw, "\n"));
}
