<?php
/**
 * API – Soumettre une tentative complète
 * POST /api/submit_attempt.php
 * Body JSON : { concours_id, mode, duree_s, answers: { question_id: [selected_option_ids] } }
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

require_login();

try {
    $input = json_decode(file_get_contents('php://input'), true);

    $concoursId = (int)($input['concours_id'] ?? 0);
    $mode       = $input['mode'] ?? 'entrainement';
    $dureeS     = isset($input['duree_s']) ? (int)$input['duree_s'] : null;
    $answers    = $input['answers'] ?? [];

    if ($concoursId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'concours_id est requis.']);
        exit;
    }

    $validModes = ['apprentissage', 'entrainement', 'examen'];
    if (!in_array($mode, $validModes, true)) {
        $mode = 'entrainement';
    }

    $userId = $_SESSION['user_id'];

    $pdo->beginTransaction();

    // Créer l'attempt
    $stmt = $pdo->prepare(
        'INSERT INTO attempts (user_id, concours_id, mode, duree_s) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $concoursId, $mode, $dureeS]);
    $attemptId = (int)$pdo->lastInsertId();

    $score   = 0;
    $total   = 0;
    $details = [];

    foreach ($answers as $questionId => $selectedIds) {
        $questionId  = (int)$questionId;
        $selectedIds = array_map('intval', (array)$selectedIds);

        // Récupérer les bonnes réponses
        $stmt = $pdo->prepare('SELECT id FROM options_qcm WHERE question_id = ? AND is_correct = 1');
        $stmt->execute([$questionId]);
        $bonnes = array_map('intval', array_column($stmt->fetchAll(), 'id'));

        // Récupérer l'explication
        $stmt = $pdo->prepare('SELECT explication FROM questions WHERE id = ?');
        $stmt->execute([$questionId]);
        $q = $stmt->fetch();

        // Comparer
        sort($bonnes);
        sort($selectedIds);
        $isCorrect = ($bonnes === $selectedIds);

        if ($isCorrect) {
            $score++;
        }
        $total++;

        // Enregistrer la réponse
        $stmt = $pdo->prepare(
            'INSERT INTO attempt_answers (attempt_id, question_id, selected_ids, correct) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $attemptId,
            $questionId,
            json_encode($selectedIds),
            $isCorrect ? 1 : 0,
        ]);

        $details[] = [
            'question_id' => $questionId,
            'correct'     => $isCorrect,
            'bonnes'      => $bonnes,
            'explication' => $q['explication'] ?? '',
        ];
    }

    // Mettre à jour le score
    $stmt = $pdo->prepare('UPDATE attempts SET score = ?, total = ? WHERE id = ?');
    $stmt->execute([$score, $total, $attemptId]);

    $pdo->commit();

    echo json_encode([
        'success'    => true,
        'attempt_id' => $attemptId,
        'score'      => $score,
        'total'      => $total,
        'details'    => $details,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Submit attempt error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur interne du serveur.']);
}
