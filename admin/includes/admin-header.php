<?php
// admin/includes/admin-header.php
// Page sets before including:  $pageTitle, $active
require_once __DIR__ . '/../../includes/admin-boot.php';

$pageTitle = $pageTitle ?? 'Dashboard';
$active    = $active    ?? 'dashboard';

// Sidebar badges (live counts)
$badges = [];
try {
    $badges['appointments'] = (int)db()->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'")->fetchColumn();
    $badges['messages']     = (int)db()->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
} catch (Throwable $e) { /* tables not created yet */ }
$clinicName = get_setting('clinic_name', 'DentEase');

// [group label, [ [key, label, href, icon], ... ]]
$nav = [
    [null, [
        ['dashboard', 'Dashboard', 'dashboard.php', 'dashboard'],
    ]],
    ['Clinic operations', [
        ['appointments', 'Appointments',  'appointments.php', 'calendar'],
        ['day',          "Dentist's day", 'day-view.php',     'clock'],
        ['messages',     'Messages',      'messages.php',     'mail'],
    ]],
    ['Clinic setup', [
        ['dentists',  'Dentists',  'dentists.php',  'dentist'],
        ['schedules', 'Schedules', 'schedules.php', 'schedule'],
        ['services',  'Services',  'services.php',  'services'],
        ['lookups',   'Lookups',   'lookups.php',   'lookups'],
    ]],
    ['Insights', [
        ['reports', 'Reports', 'reports.php', 'reports'],
    ]],
    ['System', [
        ['settings', 'Settings', 'settings.php', 'settings'],
    ]],
];
$groupIcons = ['Clinic operations' => 'activity', 'Clinic setup' => 'layers'];
$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= e($clinicName) ?> Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600&display=swap" rel="stylesheet">
  <link rel="icon" href="assets/logo.png">
  <link rel="stylesheet" href="assets/admin.css?v=<?= filemtime(__DIR__ . "/../assets/admin.css") ?>">
</head>
<body>
<div class="shell">

  <aside class="sidebar" id="sidebar" aria-label="Admin navigation">
    <a class="brand" href="dashboard.php">
      <img class="brand-logo" src="assets/logo.png" alt="">
      <span class="brand-name"><?= e($clinicName) ?></span>
      <span class="brand-tag">Admin</span>
    </a>

    <nav class="nav">
      <?php foreach ($nav as [$group, $items]): ?>
        <?php if ($group === null || count($items) === 1): ?>
          <?php foreach ($items as [$key, $label, $href, $ico]): ?>
            <a href="<?= e($href) ?>" class="nav-link<?= $active === $key ? ' is-active' : '' ?>"
               <?= $active === $key ? 'aria-current="page"' : '' ?>>
              <?= icon($ico) ?><span><?= e($label) ?></span>
              <?php if (!empty($badges[$key])): ?><span class="count"><?= (int)$badges[$key] ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        <?php else:
          $keys = array_column($items, 0);
          $isOpen = in_array($active, $keys, true);
          $sum = 0;
          foreach ($keys as $k) { $sum += (int)($badges[$k] ?? 0); }
        ?>
          <details class="nav-drop" data-group="<?= e($group) ?>"<?= $isOpen ? ' open' : '' ?>>
            <summary class="nav-link nav-sum">
              <?= icon($groupIcons[$group] ?? 'layers') ?><span><?= e($group) ?></span>
              <span class="sum-right"><?php if ($sum): ?><span class="count"><?= $sum ?></span><?php endif; ?><?= icon('chevron') ?></span>
            </summary>
            <div class="nav-sub">
              <?php foreach ($items as [$key, $label, $href, $ico]): ?>
                <a href="<?= e($href) ?>" class="nav-link<?= $active === $key ? ' is-active' : '' ?>"
                   <?= $active === $key ? 'aria-current="page"' : '' ?>>
                  <span><?= e($label) ?></span>
                  <?php if (!empty($badges[$key])): ?><span class="count"><?= (int)$badges[$key] ?></span><?php endif; ?>
                </a>
              <?php endforeach; ?>
            </div>
          </details>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>

    <div class="nav-foot">
      <a href="<?= e(BASE_URL) ?>/patient/index.php" target="_blank" rel="noopener" class="nav-link"><?= icon('external') ?><span>View website</span></a>
      <a href="<?= e(BASE_URL) ?>/patient/logout-v2.php" class="nav-link"><?= icon('logout') ?><span>Log out</span></a>
    </div>
  </aside>
  <div class="scrim" id="scrim"></div>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu-btn" id="menuBtn" type="button" aria-label="Open menu"><?= icon('menu') ?></button>
      <h1 class="page-title"><?= e($pageTitle) ?></h1>
      <div class="topbar-right">
        <button class="icon-btn" id="themeToggle" type="button" aria-label="Switch light or dark mode">
          <span class="when-light"><?= icon('moon') ?></span><span class="when-dark"><?= icon('sun') ?></span>
        </button>
        <span class="who"><?= e($_SESSION['user_name'] ?? 'Admin') ?></span>
        <a class="btn btn-ghost" href="<?= e(BASE_URL) ?>/patient/logout-v2.php">Log out</a>
      </div>
    </header>

    <main class="content">
      <?php if ($flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
      <?php endif; ?>
