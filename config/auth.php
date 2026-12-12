<?php
/**
 * Helpers d'authentification basés sur les sessions PHP.
 */

require_once __DIR__ . '/app.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function is_api_request(): bool
{
    return str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']) && is_int($_SESSION['user_id']);
}

function current_user(PDO $pdo): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, pseudo, email, role, avatar, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        $_SESSION = [];
        return null;
    }

    return $user;
}

function getCurrentUser(): ?array
{
    global $pdo;
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        return null;
    }
    return current_user($pdo);
}

function require_login(): void
{
    if (!is_logged_in()) {
        if (is_api_request()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Vous devez être connecté.']);
            exit;
        }
        $redirect = urlencode($_SERVER['REQUEST_URI'] ?? app_url('dashboard.php'));
        header('Location: ' . app_url('login.php') . '?redirect=' . $redirect);
        exit;
    }
}

function require_admin(PDO $pdo): void
{
    require_login();

    $user = current_user($pdo);

    if (!$user || !in_array($user['role'], ['admin', 'editeur'], true)) {
        if (is_api_request()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Accès réservé aux administrateurs.']);
            exit;
        }
        header('Location: ' . app_url('dashboard.php') . '?error=acces_refuse');
        exit;
    }
}

function is_admin(PDO $pdo): bool
{
    $user = current_user($pdo);
    return $user && in_array($user['role'], ['admin', 'editeur'], true);
}
