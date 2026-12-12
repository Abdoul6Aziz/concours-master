<?php
/**
 * API – Inscription utilisateur
 * POST /api/register.php
 * Body JSON : { pseudo, email, password }
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);

    $pseudo   = trim($input['pseudo'] ?? '');
    $email    = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';

    // --- Validation ---
    $errors = [];

    if ($pseudo === '') {
        $errors[] = 'Le pseudo est requis.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Adresse email invalide.';
    }

    if (mb_strlen($password) < 8) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
        exit;
    }

    // --- Unicité email ---
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Cet email est déjà utilisé.']);
        exit;
    }

    // --- Unicité pseudo ---
    $stmt = $pdo->prepare('SELECT id FROM users WHERE pseudo = ?');
    $stmt->execute([$pseudo]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Ce pseudo est déjà pris.']);
        exit;
    }

    // --- Insertion ---
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO users (pseudo, email, password_hash, role) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$pseudo, $email, $hash, 'etudiant']);

    $newUserId = (int)$pdo->lastInsertId();
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id'] = $newUserId;

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Inscription réussie ! Redirection en cours...',
        'user'    => [
            'id'     => $newUserId,
            'pseudo' => $pseudo,
            'role'   => 'etudiant',
        ],
    ]);
} catch (Throwable $e) {
    error_log('Register error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur interne du serveur.']);
}
