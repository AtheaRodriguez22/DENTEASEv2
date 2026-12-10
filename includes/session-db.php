<?php
// includes/session-db.php - keeps PHP sessions in the Supabase table `php_sessions`.
// Needed on Vercel: every request may run on a different short-lived server, so the usual
// "sessions as files" would log people out at random. Loaded by api/index.php before any page runs.
require_once __DIR__ . '/pdo.php';

class DentSessionHandler implements SessionHandlerInterface
{
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        try {
            $st = db()->prepare('SELECT data FROM php_sessions WHERE id = ? AND updated_at > NOW() - INTERVAL \'2 days\'');
            $st->execute([$id]);
            $v = $st->fetchColumn();
            return $v === false ? '' : (string) base64_decode($v);
        } catch (Throwable $e) {
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        try {
            db()->prepare(
                'INSERT INTO php_sessions (id, data, updated_at) VALUES (?, ?, NOW())
                 ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, updated_at = NOW()'
            )->execute([$id, base64_encode($data)]);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function destroy(string $id): bool
    {
        try {
            db()->prepare('DELETE FROM php_sessions WHERE id = ?')->execute([$id]);
        } catch (Throwable $e) {
        }
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            return db()->exec("DELETE FROM php_sessions WHERE updated_at < NOW() - INTERVAL '2 days'");
        } catch (Throwable $e) {
            return 0;
        }
    }
}

session_set_save_handler(new DentSessionHandler(), true);
