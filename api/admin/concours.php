<?php
/**
 * API Admin – CRUD Concours
 * GET    /api/admin/concours.php          → liste tous les concours (avec compteurs)
 * POST   /api/admin/concours.php          → créer un concours
 * PUT    /api/admin/concours.php          → modifier un concours
 * DELETE /api/admin/concours.php?id=X     → supprimer un concours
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
            'SELECT c.*,
                    (SELECT COUNT(*) FROM questions q WHERE q.concours_id = c.id) AS questions_count,
                    (SELECT COUNT(*) FROM matieres m WHERE m.concours_id = c.id) AS matieres_count,
                    (SELECT COUNT(*) FROM attempts a WHERE a.concours_id = c.id) AS attempts_count
             FROM concours c
             ORDER BY c.created_at DESC'
        );
        $concours = $stmt->fetchAll();

        echo json_encode(['success' => true, 'data' => $concours]);

    // ===================== POST =====================
    } elseif ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        $nom         = trim($input['nom'] ?? '');
        $domaine     = trim($input['domaine'] ?? '');
        $description = trim($input['description'] ?? '');
        $conditions  = trim($input['conditions'] ?? '');
        $image       = trim($input['image'] ?? '');
        $publie      = (int)($input['publie'] ?? 0);

        if ($nom === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Le nom du concours est requis.']);
            exit;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO concours (nom, domaine, description, conditions, image, publie)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$nom, $domaine, $description, $conditions, $image ?: null, $publie]);

        $id = (int)$pdo->lastInsertId();

        echo json_encode([
            'success' => true,
            'message' => 'Concours créé avec succès.',
            'id'      => $id,
        ]);

    // ===================== PUT =====================
    } elseif ($method === 'PUT') {
        $input = json_decode(file_get_contents('php://input'), true);

        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID du concours requis.']);
            exit;
        }

        $fields = [];
        $params = [];

        foreach (['nom', 'domaine', 'description', 'conditions', 'image'] as $f) {
            if (isset($input[$f])) {
                $fields[] = "$f = ?";
                $params[] = trim($input[$f]);
            }
        }
        if (isset($input['publie'])) {
            $fields[] = 'publie = ?';
            $params[] = (int)$input['publie'];
        }

        if (empty($fields)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Aucun champ à mettre à jour.']);
            exit;
        }

        $params[] = $id;
        $sql = 'UPDATE concours SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode(['success' => true, 'message' => 'Concours mis à jour.']);

    // ===================== DELETE =====================
    } elseif ($method === 'DELETE') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = (int)($input['id'] ?? $_GET['id'] ?? 0);

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID du concours requis.']);
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM concours WHERE id = ?');
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Concours supprimé.']);

    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    }
} catch (Throwable $e) {
    error_log('Admin concours error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur interne du serveur.']);
}
