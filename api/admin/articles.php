<?php
/**
 * API Admin – CRUD Articles & Guides
 * GET    /api/admin/articles.php      → liste tous les articles
 * POST   /api/admin/articles.php      → créer un article
 * PUT    /api/admin/articles.php      → modifier un article
 * DELETE /api/admin/articles.php?id=X → supprimer un article
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

require_admin($pdo);

function make_slug(string $text): string
{
    $text = mb_strtolower($text, 'UTF-8');
    $replacements = [
        'à'=>'a','á'=>'a','â'=>'a','ä'=>'a','ç'=>'c','è'=>'e','é'=>'e','ê'=>'e','ë'=>'e',
        'ì'=>'i','í'=>'i','î'=>'i','ï'=>'i','ñ'=>'n','ò'=>'o','ó'=>'o','ô'=>'o','ö'=>'o',
        'ù'=>'u','ú'=>'u','û'=>'u','ü'=>'u','ý'=>'y','ÿ'=>'y','œ'=>'oe','æ'=>'ae',
    ];
    $text = strtr($text, $replacements);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : ('article-' . time());
}

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $stmt = $pdo->query('SELECT * FROM articles ORDER BY created_at DESC');
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    } elseif ($method === 'POST') {
        $input        = json_decode(file_get_contents('php://input'), true);
        $titre        = trim($input['titre'] ?? '');
        $categorie    = trim($input['categorie'] ?? 'Méthodologie');
        $resume       = trim($input['resume'] ?? '');
        $contenu      = trim($input['contenu'] ?? '');
        $tempsLecture = max(1, (int)($input['temps_lecture'] ?? 4));
        $auteur       = trim($input['auteur'] ?? 'Équipe Concours Master');
        $publie       = (int)($input['publie'] ?? 1);

        if ($titre === '' || $resume === '' || $contenu === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Titre, résumé et contenu sont requis.']);
            exit;
        }

        $baseSlug = make_slug($titre);
        $slug = $baseSlug;
        $i = 2;
        $check = $pdo->prepare('SELECT id FROM articles WHERE slug = ?');
        while (true) {
            $check->execute([$slug]);
            if (!$check->fetch()) break;
            $slug = $baseSlug . '-' . $i++;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO articles (titre, slug, categorie, resume, contenu, temps_lecture, auteur, publie)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$titre, $slug, $categorie ?: 'Méthodologie', $resume, $contenu, $tempsLecture, $auteur ?: 'Équipe Concours Master', $publie]);

        echo json_encode([
            'success' => true,
            'message' => 'Article publié avec succès.',
            'id'      => (int)$pdo->lastInsertId(),
        ]);
    } elseif ($method === 'PUT') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = (int)($input['id'] ?? 0);

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID article requis.']);
            exit;
        }

        $fields = [];
        $params = [];
        foreach (['titre', 'categorie', 'resume', 'contenu', 'auteur'] as $f) {
            if (isset($input[$f])) {
                $fields[] = "$f = ?";
                $params[] = trim($input[$f]);
            }
        }
        foreach (['temps_lecture', 'publie'] as $f) {
            if (isset($input[$f])) {
                $fields[] = "$f = ?";
                $params[] = (int)$input[$f];
            }
        }

        if (empty($fields)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Aucun champ à modifier.']);
            exit;
        }

        $params[] = $id;
        $stmt = $pdo->prepare('UPDATE articles SET ' . implode(', ', $fields) . ' WHERE id = ?');
        $stmt->execute($params);

        echo json_encode(['success' => true, 'message' => 'Article mis à jour.']);
    } elseif ($method === 'DELETE') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = (int)($input['id'] ?? $_GET['id'] ?? 0);

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID article requis.']);
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM articles WHERE id = ?');
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Article supprimé.']);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    }
} catch (Throwable $e) {
    error_log('Admin articles error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur interne du serveur.']);
}
