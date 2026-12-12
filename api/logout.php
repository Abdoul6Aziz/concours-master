<?php
/**
 * API – Déconnexion
 * POST|GET /api/logout.php
 */

require_once __DIR__ . '/../config/auth.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

session_destroy();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && !str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
    header('Location: ' . app_url('login.php'));
    exit;
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success' => true, 'message' => 'Déconnexion réussie.']);
