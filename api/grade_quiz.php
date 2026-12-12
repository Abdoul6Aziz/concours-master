<?php
/**
 * API – Correction d'une session QCM pour les visiteurs non connectés (mode invité)
 * POST /api/grade_quiz.php
 * Body JSON : { answers: { question_id: [selected_option_ids] } }
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

try {
    $input   = json_decode(file_get_contents('php://input'), true);
    $answers = $input['answers'] ?? [];

    if (!is_array($answers) || empty($answers)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Aucune réponse fournie.']);
        exit;
    }

    $score   = 0;
    $total   = 0;
    $details = [];

    $stmtOpt = $pdo->prepare('SELECT id FROM options_qcm WHERE question_id = ? AND is_correct = 1');
    $stmtQ   = $pdo->prepare('SELECT explication FROM questions WHERE id = ?');

    foreach ($answers as $questionId => $selectedIds) {
        $questionId  = (int)$questionId;
        $selectedIds = array_map('intval', (array)$selectedIds);

        $stmtOpt->execute([$questionId]);
        $bonnes = array_map('intval', array_column($stmtOpt->fetchAll(), 'id'));

        $stmtQ->execute([$questionId]);
        $q = $stmtQ->fetch();

        sort($bonnes);
        sort($selectedIds);
        $isCorrect = ($bonnes === $selectedIds);

        if ($isCorrect) {
            $score++;
        }
        $total++;

        $details[] = [
            'question_id' => $questionId,
            'correct'     => $isCorrect,
            'bonnes'      => $bonnes,
            'explication' => $q['explication'] ?? '',
        ];
    }

    echo json_encode([
        'success' => true,
        'saved'   => false,
        'score'   => $score,
        'total'   => $total,
        'details' => $details,
    ]);
} catch (Throwable $e) {
    error_log('Grade quiz error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur interne du serveur.']);
}
