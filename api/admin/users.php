<?php
/**
 * API Admin – Gestion des utilisateurs
 * GET    /api/admin/users.php        → lister tous les utilisateurs (+ nb tentatives)
 * PUT    /api/admin/users.php        → modifier le rôle d'un utilisateur
 * DELETE /api/admin/users.php?id=X   → supprimer un utilisateur
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

require_admin($pdo);

try {
    $method = $_SERVER['REQUEST_METHOD'];

    // ===================== GET =====================
    if ($method === 'GET') {
        $stmt = $pdo->query(
            'SELECT u.id, u.pseudo, u.email, u.role, u.avatar, u.created_at,
                    (SELECT COUNT(*) FROM attempts a WHERE a.user_id = u.id) AS attempts_count
             FROM users u
             ORDER BY u.created_at DESC'
        );

        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);

    // ===================== PUT =====================
    } elseif ($method === 'PUT') {
        $input = json_decode(file_get_contents('php://input'), true);

        $id   = (int)($input['id'] ?? 0);
        $role = $input['role'] ?? '';

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID utilisateur requis.']);
            exit;
        }

        $validRoles = ['etudiant', 'admin', 'editeur'];
        if (!in_array($role, $validRoles, true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Rôle invalide. Valeurs acceptées : etudiant, admin, editeur.']);
            exit;
        }

        // Empêcher de se retirer soi-même le rôle admin
        if ($id === $_SESSION['user_id'] && $role !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Vous ne pouvez pas modifier votre propre rôle.']);
            exit;
        }

        $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$role, $id]);

        echo json_encode(['success' => true, 'message' => 'Rôle mis à jour.']);

    // ===================== DELETE =====================
    } elseif ($method === 'DELETE') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = (int)($input['id'] ?? $_GET['id'] ?? 0);

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID utilisateur requis.']);
            exit;
        }

        // Empêcher la suppression de son propre compte
        if ($id === $_SESSION['user_id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Vous ne pouvez pas supprimer votre propre compte.']);
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Utilisateur supprimé.']);

    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    }
} catch (Throwable $e) {
    error_log('Admin users error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur interne du serveur.']);
}
