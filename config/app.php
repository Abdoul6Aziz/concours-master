<?php
/**
 * Configuration générale & détection automatique de l'URL de base.
 * Charge également un fichier .env à la racine du projet s'il existe.
 */

if (!defined('APP_CONFIG_LOADED')) {
    define('APP_CONFIG_LOADED', true);

    $envFile = dirname(__DIR__) . '/.env';
    if (is_file($envFile) && is_readable($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines !== false) {
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                    continue;
                }
                [$key, $val] = explode('=', $line, 2);
                $key = trim($key);
                $val = trim($val);
                if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                    (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
                    $val = substr($val, 1, -1);
                }
                if ($key !== '' && getenv($key) === false && !isset($_ENV[$key])) {
                    $_ENV[$key] = $val;
                    putenv("$key=$val");
                }
            }
        }
    }

    /**
     * Lit une variable d'environnement avec valeur par défaut.
     */
    function env_val(string $key, string $default = ''): string
    {
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string)$_ENV[$key];
        }
        $v = getenv($key);
        return ($v !== false && $v !== '') ? (string)$v : $default;
    }

    // Détection automatique du sous-dossier (ex: /concours-master en local XAMPP, '' à la racine en prod)
    $configuredBase = getenv('APP_BASE_URL');
    if ($configuredBase === false && isset($_ENV['APP_BASE_URL'])) {
        $configuredBase = $_ENV['APP_BASE_URL'];
    }

    if ($configuredBase !== false && $configuredBase !== null) {
        $detectedBase = rtrim((string)$configuredBase, '/');
    } else {
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        $appRoot = realpath(dirname(__DIR__));
        $detectedBase = '';

        if ($docRoot && $appRoot) {
            $docNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
            $appNorm = rtrim(str_replace('\\', '/', $appRoot), '/');
            if ($appNorm !== $docNorm && str_starts_with(strtolower($appNorm), strtolower($docNorm . '/'))) {
                $detectedBase = substr($appNorm, strlen($docNorm));
            }
        }
    }

    define('APP_BASE_URL', $detectedBase);
}

function app_base(): string
{
    return APP_BASE_URL;
}

function app_url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return APP_BASE_URL === '' ? '/' : APP_BASE_URL . '/';
    }
    return APP_BASE_URL . '/' . $clean;
}
