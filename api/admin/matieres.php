<?php
/**
 * API Admin – CRUD Matières
 * GET    /api/admin/matieres.php?concours_id=X → liste les matières
 * POST   /api/admin/matieres.php               → créer une matière
 * DELETE /api/admin/matieres.php?id=X          → supprimer une matière
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

require_admin($pdo);

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $concoursId = (int)($_GET['concours_id'] ?? 0);
        if ($concoursId > 0) {
            $stmt = $pdo->prepare(
                'SELECT m.*, (SELECT COUNT(*) FROM questions q WHERE q.matiere_id = m.id) AS questions_count
                 FROM matieres m WHERE m.concours_id = ? ORDER BY m.nom ASC'
            );
            $stmt->execute([$concoursId]);
        } else {
            $stmt = $pdo->query(
                'SELECT m.*, c.nom AS concours_nom,
                        (SELECT COUNT(*) FROM questions q WHERE q.matiere_id = m.id) AS questions_count
                 FROM matieres m
                 JOIN concours c ON c.id = m.concours_id
                 ORDER BY c.nom ASC, m.nom ASC'
            );
        }
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    } elseif ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $concoursId = (int)($input['concours_id'] ?? 0);
        $nom = trim($input['nom'] ?? '');

        if ($concoursId <= 0 || $nom === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'concours_id et nom sont requis.']);
            exit;
        }

        $stmt = $pdo->prepare('INSERT INTO matieres (concours_id, nom) VALUES (?, ?)');
        $stmt->execute([$concoursId, $nom]);

        echo json_encode([
            'success' => true,
            'message' => 'Matière créée avec succès.',
            'id'      => (int)$pdo->lastInsertId(),
        ]);
    } elseif ($method === 'DELETE') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = (int)($input['id'] ?? $_GET['id'] ?? 0);

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID matière requis.']);
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM matieres WHERE id = ?');
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Matière supprimée.']);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    }
} catch (Throwable $e) {
    error_log('Admin matieres error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur interne du serveur.']);
}
