<?php
/**
 * API – Profil utilisateur
 * GET  /api/profile.php   → profil + statistiques
 * PUT  /api/profile.php   → modifier le pseudo ou le mot de passe
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

require_login();

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $userId = $_SESSION['user_id'];

        $stmt = $pdo->prepare(
            'SELECT id, pseudo, email, role, avatar, created_at FROM users WHERE id = ?'
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable.']);
            exit;
        }

        // Statistiques
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) AS attempts_count,
                    COALESCE(AVG(CASE WHEN total > 0 THEN (score * 100.0 / total) END), 0) AS avg_score,
                    COALESCE(MAX(CASE WHEN total > 0 THEN (score * 100.0 / total) END), 0) AS best_score,
                    COALESCE(SUM(total), 0) AS total_questions
             FROM attempts WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
        $stats = $stmt->fetch();

        echo json_encode([
            'success' => true,
            'user'    => $user,
            'stats'   => [
                'attempts_count'  => (int)$stats['attempts_count'],
                'avg_score'       => round((float)$stats['avg_score'], 1),
                'best_score'      => round((float)$stats['best_score'], 1),
                'total_questions' => (int)$stats['total_questions'],
            ],
        ]);
    } elseif ($method === 'PUT') {
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? 'pseudo';

        if ($action === 'password') {
            $currentPassword = $input['current_password'] ?? '';
            $newPassword     = $input['new_password'] ?? '';

            if ($currentPassword === '' || mb_strlen($newPassword) < 8) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Mot de passe actuel requis et nouveau mot de passe de 8 caractères minimum.']);
                exit;
            }

            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $row = $stmt->fetch();

            if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Le mot de passe actuel est incorrect.']);
                exit;
            }

            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([$hash, $_SESSION['user_id']]);

            echo json_encode(['success' => true, 'message' => 'Mot de passe mis à jour avec succès.']);
            exit;
        }

        $pseudo = trim($input['pseudo'] ?? '');

        if ($pseudo === '' || mb_strlen($pseudo) < 2) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Le pseudo doit contenir au moins 2 caractères.']);
            exit;
        }

        // Vérifier l'unicité
        $stmt = $pdo->prepare('SELECT id FROM users WHERE pseudo = ? AND id != ?');
        $stmt->execute([$pseudo, $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Ce pseudo est déjà pris.']);
            exit;
        }

        $stmt = $pdo->prepare('UPDATE users SET pseudo = ? WHERE id = ?');
        $stmt->execute([$pseudo, $_SESSION['user_id']]);

        echo json_encode(['success' => true, 'message' => 'Pseudo mis à jour avec succès.']);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    }
} catch (Throwable $e) {
    error_log('Profile error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur interne du serveur.']);
}
