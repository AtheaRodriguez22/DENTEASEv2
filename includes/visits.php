<?php
// includes/visits.php - include on PUBLIC and PATIENT pages (not admin) after session.php.
require_once __DIR__ . '/pdo.php';

if (empty($_SESSION['visit_counted'])) {            // once per browser session
    $_SESSION['visit_counted'] = true;

    // Personal count (cookie)
    $_SESSION['last_visit'] = $_COOKIE['last_visit'] ?? null;
    $mine = (int)($_COOKIE['visit_count'] ?? 0) + 1;
    $opts = ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax'];
    setcookie('visit_count', (string)$mine, $opts);
    setcookie('last_visit', date('Y-m-d H:i'), $opts);
    $_COOKIE['visit_count'] = $mine;

    // Site-wide count (database)
    try {
        db()->prepare(
            'INSERT INTO site_visits (visit_date, visits) VALUES (CURRENT_DATE, 1)
             ON CONFLICT (visit_date) DO UPDATE SET visits = site_visits.visits + 1'
        )->execute();
    } catch (Throwable $e) { /* never break a public page because of a counter */ }
}
