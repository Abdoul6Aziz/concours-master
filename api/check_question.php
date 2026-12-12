<?php
/**
 * API – Vérifier une réponse à une question
 * POST /api/check_question.php
 * Body JSON : { question_id, selected_ids: [int] }
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);

    $questionId  = (int)($input['question_id'] ?? 0);
    $selectedIds = array_map('intval', $input['selected_ids'] ?? []);

    if ($questionId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'question_id est requis.']);
        exit;
    }

    // Récupérer les bonnes réponses
    $stmt = $pdo->prepare('SELECT id FROM options_qcm WHERE question_id = ? AND is_correct = 1');
    $stmt->execute([$questionId]);
    $bonnes = array_column($stmt->fetchAll(), 'id');
    $bonnes = array_map('intval', $bonnes);

    // Récupérer l'explication
    $stmt = $pdo->prepare('SELECT explication FROM questions WHERE id = ?');
    $stmt->execute([$questionId]);
    $question = $stmt->fetch();

    if (!$question) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Question introuvable.']);
        exit;
    }

    // Comparer
    sort($bonnes);
    sort($selectedIds);
    $correct = ($bonnes === $selectedIds);

    echo json_encode([
        'success'     => true,
        'correct'     => $correct,
        'bonnes'      => $bonnes,
        'explication' => $question['explication'] ?? '',
    ]);
} catch (Throwable $e) {
    error_log('Check question error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur interne du serveur.']);
}
