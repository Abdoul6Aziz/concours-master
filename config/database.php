<?php
/**
 * Connexion PDO à la base de données MySQL (local XAMPP ou hébergement en ligne via .env)
 */

require_once __DIR__ . '/app.php';

$dbHost = env_val('DB_HOST', '127.0.0.1');
$dbPort = env_val('DB_PORT', '3306');
$dbName = env_val('DB_NAME', 'concours_master');
$dbUser = env_val('DB_USER', 'root');
$dbPass = env_val('DB_PASS', '');

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log('DB Connection Error: ' . $e->getMessage());
    $isApi = str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    http_response_code(500);
    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données MySQL.']);
    } else {
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Service temporairement indisponible</title><style>body{font-family:system-ui,sans-serif;background:#F4F6FA;color:#101B35;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:1rem}.card{background:#fff;border-radius:16px;padding:2rem;max-width:520px;box-shadow:0 10px 30px rgba(16,27,53,.08)}code{background:#F4F6FA;padding:2px 6px;border-radius:6px}</style></head><body><div class="card"><h2>Connexion MySQL indisponible</h2><p>Impossible de se connecter à la base de données. Vérifiez que MySQL est démarré et que vos paramètres (<code>.env</code> ou XAMPP) sont corrects.</p></div></body></html>';
    }
    exit;
}

function getDBConnection(): PDO
{
    global $pdo;
    return $pdo;
}
