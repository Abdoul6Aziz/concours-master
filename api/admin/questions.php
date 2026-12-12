<?php
/**
 * API Admin – CRUD Questions + Options
 * GET    ?concours_id=X        → lister les questions d'un concours (avec options)
 * POST                         → créer une question + ses options
 * PUT                          → modifier une question + ses options
 * DELETE ?id=X                 → supprimer une question
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

require_admin($pdo);

try {
    $method = $_SERVER['REQUEST_METHOD'];

    // ===================== GET =====================
    if ($method === 'GET') {
        $concoursId = (int)($_GET['concours_id'] ?? 0);

        $sql = 'SELECT q.*, m.nom AS matiere_nom
                FROM questions q
                LEFT JOIN matieres m ON m.id = q.matiere_id';
        $params = [];

        if ($concoursId > 0) {
            $sql .= ' WHERE q.concours_id = ?';
            $params[] = $concoursId;
        }

        $sql .= ' ORDER BY q.created_at DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $questions = $stmt->fetchAll();

        // Charger les options pour chaque question
        $stmtOpt = $pdo->prepare('SELECT id, texte, is_correct FROM options_qcm WHERE question_id = ?');
        foreach ($questions as &$q) {
            $stmtOpt->execute([$q['id']]);
            $q['options'] = $stmtOpt->fetchAll();
        }
        unset($q);

        echo json_encode(['success' => true, 'data' => $questions]);

    // ===================== POST =====================
    } elseif ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        $concoursId = (int)($input['concours_id'] ?? 0);
        $matiereId  = !empty($input['matiere_id']) ? (int)$input['matiere_id'] : null;
        $enonce     = trim($input['enonce'] ?? '');
        $explication = trim($input['explication'] ?? '');
        $multiple   = (int)($input['multiple'] ?? 0);
        $difficulte = (int)($input['difficulte'] ?? 1);
        $publie     = (int)($input['publie'] ?? 0);
        $options    = $input['options'] ?? [];

        if ($concoursId <= 0 || $enonce === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'concours_id et enonce sont requis.']);
            exit;
        }

        if (empty($options) || count($options) < 2) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Au moins 2 options sont requises.']);
            exit;
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'INSERT INTO questions (concours_id, matiere_id, enonce, explication, multiple, difficulte, publie)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$concoursId, $matiereId, $enonce, $explication, $multiple, $difficulte, $publie]);
        $questionId = (int)$pdo->lastInsertId();

        $stmtOpt = $pdo->prepare(
            'INSERT INTO options_qcm (question_id, texte, is_correct) VALUES (?, ?, ?)'
        );
        foreach ($options as $opt) {
            $stmtOpt->execute([
                $questionId,
                trim($opt['texte'] ?? ''),
                (int)($opt['is_correct'] ?? 0),
            ]);
        }

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Question créée avec succès.',
            'id'      => $questionId,
        ]);

    // ===================== PUT =====================
    } elseif ($method === 'PUT') {
        $input = json_decode(file_get_contents('php://input'), true);

        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID de la question requis.']);
            exit;
        }

        $pdo->beginTransaction();

        // Mise à jour des champs de la question
        $fields = [];
        $params = [];

        foreach (['enonce', 'explication'] as $f) {
            if (isset($input[$f])) {
                $fields[] = "$f = ?";
                $params[] = trim($input[$f]);
            }
        }
        foreach (['concours_id', 'matiere_id', 'multiple', 'difficulte', 'publie', 'officiel'] as $f) {
            if (isset($input[$f])) {
                $fields[] = "$f = ?";
                $params[] = $input[$f] === null ? null : (int)$input[$f];
            }
        }

        if (!empty($fields)) {
            $params[] = $id;
            $sql = 'UPDATE questions SET ' . implode(', ', $fields) . ' WHERE id = ?';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
        }

        // Mise à jour des options (supprimer + ré-insérer)
        if (isset($input['options']) && is_array($input['options'])) {
            $pdo->prepare('DELETE FROM options_qcm WHERE question_id = ?')->execute([$id]);

            $stmtOpt = $pdo->prepare(
                'INSERT INTO options_qcm (question_id, texte, is_correct) VALUES (?, ?, ?)'
            );
            foreach ($input['options'] as $opt) {
                $stmtOpt->execute([
                    $id,
                    trim($opt['texte'] ?? ''),
                    (int)($opt['is_correct'] ?? 0),
                ]);
            }
        }

        $pdo->commit();

        echo json_encode(['success' => true, 'message' => 'Question mise à jour.']);

    // ===================== DELETE =====================
    } elseif ($method === 'DELETE') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = (int)($input['id'] ?? $_GET['id'] ?? 0);

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID de la question requis.']);
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM questions WHERE id = ?');
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Question supprimée.']);

    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Admin questions error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur interne du serveur.']);
}
