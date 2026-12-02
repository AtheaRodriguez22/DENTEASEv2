<?php
// includes/auth.php - server-side access control.
require_once __DIR__ . '/config.php';

function require_admin(): void
{
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: ' . BASE_URL . '/patient/signin-login-v2.php');
        exit;
    }
}

function require_patient(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/patient/signin-login-v2.php');
        exit;
    }
    if (($_SESSION['role'] ?? '') === 'admin') {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
        exit;
    }
}
