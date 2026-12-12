<?php
/**
 * API Admin – Statistiques du tableau de bord
 * GET /api/admin/stats.php
 *
 * Retourne :
 *  - Compteurs globaux (users, concours, questions, attempts)
 *  - 10 dernières tentatives
 *  - Top scores
 *  - Tentatives par jour (30 derniers jours)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

try {
    // --- Compteurs globaux ---
    $totals = [];
    foreach (['users', 'concours', 'questions', 'attempts'] as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) AS cnt FROM {$table}");
        $totals[$table] = (int)$stmt->fetch()['cnt'];
    }

    // --- 10 dernières tentatives ---
    $stmt = $pdo->query(
        'SELECT a.id, a.score, a.total, a.mode, a.duree_s, a.created_at,
                u.pseudo, c.nom AS concours_nom
         FROM attempts a
         JOIN users u ON u.id = a.user_id
         JOIN concours c ON c.id = a.concours_id
         ORDER BY a.created_at DESC
         LIMIT 10'
    );
    $recentAttempts = $stmt->fetchAll();

    // --- Top scores (meilleurs résultats, % réussite) ---
    $stmt = $pdo->query(
        'SELECT a.id, a.score, a.total,
                ROUND(a.score * 100.0 / a.total, 1) AS pct,
                a.mode, a.created_at,
                u.pseudo, c.nom AS concours_nom
         FROM attempts a
         JOIN users u ON u.id = a.user_id
         JOIN concours c ON c.id = a.concours_id
         WHERE a.total > 0
         ORDER BY pct DESC, a.created_at DESC
         LIMIT 10'
    );
    $topScores = $stmt->fetchAll();

    // --- Tentatives par jour (30 derniers jours) ---
    $stmt = $pdo->query(
        "SELECT DATE(created_at) AS jour, COUNT(*) AS total
         FROM attempts
         WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
         GROUP BY DATE(created_at)
         ORDER BY jour ASC"
    );
    $attemptsPerDay = $stmt->fetchAll();

    echo json_encode([
        'success'          => true,
        'totals'           => $totals,
        'recent_attempts'  => $recentAttempts,
        'top_scores'       => $topScores,
        'attempts_per_day' => $attemptsPerDay,
    ]);
} catch (Throwable $e) {
    error_log('Admin stats error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur interne du serveur.']);
}
