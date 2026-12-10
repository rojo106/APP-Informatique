<?php
declare(strict_types=1);

/**
 * Configuration générale de l'application RoueLibre (MVC PHP 8.2).
 * Les identifiants par défaut correspondent à XAMPP en local.
 */

define('APP_NAME', 'RoueLibre');
define('APP_ROOT', dirname(__DIR__));
define('APP_DEBUG', true);

// Configuration base de données (MySQL via XAMPP / phpMyAdmin)
define('DB_HOST', getenv('ROUELIBRE_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('ROUELIBRE_DB_PORT') ?: '3306');
define('DB_NAME', getenv('ROUELIBRE_DB_NAME') ?: 'rouelibre');
define('DB_USER', getenv('ROUELIBRE_DB_USER') ?: 'root');
define('DB_PASS', getenv('ROUELIBRE_DB_PASS') ?: '');

// Paramètres métier (retours Mme Kazi & spécifications v1.0)
define('MAX_TRIP_HOURS', 24);
define('INSURANCE_EXCESS_EUR', 500);
define('RESERVATION_HOLD_MINUTES', 3);
define('MAX_STORED_PHOTOS', 40);

// Démarrage sécurisé de la session
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

// Gestion de la langue (FR par défaut, commutable en EN via ?lang=fr|en)
if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
define('APP_LANG', $_SESSION['lang'] ?? 'fr');

// Token CSRF unique par session pour sécuriser les requêtes POST
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Échappe une chaîne pour un affichage HTML sûr (protection XSS).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Retourne le texte selon la langue active (FR ou EN).
 */
function tr(string $fr, string $en): string
{
    return APP_LANG === 'en' ? $en : $fr;
}

/**
 * Formate un tarif en euros selon la langue active.
 */
function formatMoney(float $amount): string
{
    if (APP_LANG === 'en') {
        return '€' . number_format($amount, 2, '.', ',');
    }
    return number_format($amount, 2, ',', ' ') . ' €';
}

/**
 * Construit une URL interne compatible aussi bien avec Apache/XAMPP qu'avec `php -S`.
 */
function routeUrl(string $page = 'accueil', array $params = []): string
{
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $base = rtrim($script, '/');
    $query = array_merge(['page' => $page], $params);
    return ($base === '' ? '' : $base) . '/index.php?' . http_build_query($query);
}

/**
 * Construit le chemin vers un fichier statique dans public/assets/.
 */
function assetUrl(string $path): string
{
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $base = rtrim($script, '/');
    return ($base === '' ? '' : $base) . '/' . ltrim($path, '/');
}
