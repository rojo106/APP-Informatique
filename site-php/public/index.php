<?php
declare(strict_types=1);

/**
 * Contrôleur frontal (Front Controller) — Routeur principal MVC de RoueLibre.
 * Point d'entrée unique : public/index.php?page=<route>
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once APP_ROOT . '/config/database.php';

// Autoloader simple pour models/ et controllers/
spl_autoload_register(static function (string $class): void {
    foreach (['/models/', '/controllers/'] as $folder) {
        $file = APP_ROOT . $folder . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// Détermination de la route demandée
$page = trim((string)($_GET['page'] ?? 'accueil'), '/');
if ($page === '') {
    $page = 'accueil';
}

try {
    match ($page) {
        'accueil', 'home'          => (new HomeController())->index(),
        'carte', 'reserver', 'map' => (new CarteController())->index(),
        'faq', 'aide'              => (new InfoController())->faq(),
        'cgu'                      => (new InfoController())->cgu(),
        'mentions', 'mentions-legales' => (new InfoController())->mentions(),
        'confidentialite'          => (new InfoController())->confidentialite(),
        'connexion'                => (new InfoController())->comingSoon('connexion'),
        'assistance'               => (new InfoController())->comingSoon('assistance'),
        'compte'                   => (new InfoController())->comingSoon('compte'),

        // Endpoints API JSON (AJAX / Fetch)
        'api/vehicules'            => (new CarteController())->apiList(),
        'api/vehicule'             => (new CarteController())->apiShow(),
        'api/faq'                  => (new InfoController())->apiFaqSearch(),
        'api/contact'              => (new SupportController())->apiContact(),

        default => (static function (): void {
            http_response_code(404);
            $pageTitle  = 'RoueLibre — 404';
            $activePage = '';
            ob_start();
            require APP_ROOT . '/views/errors/404.php';
            $content = (string)ob_get_clean();
            require APP_ROOT . '/views/layouts/main.php';
        })(),
    };
} catch (PDOException $e) {
    $isApi = str_starts_with($page, 'api/');
    http_response_code(500);
    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'    => false,
            'error' => APP_DEBUG
                ? 'Erreur base de données : ' . $e->getMessage()
                : 'Base de données momentanément indisponible.',
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>RoueLibre — Base de données</title>'
           . '<style>body{font-family:system-ui,sans-serif;background:#F7FAF8;color:#243439;padding:48px;max-width:680px;margin:auto;line-height:1.6}'
           . '.box{background:#fff;border:1px solid #D5E1DA;border-radius:12px;padding:28px}h1{color:#173B35;margin-top:0}'
           . 'code{background:#E7F3EC;padding:2px 6px;border-radius:5px}</style></head><body><div class="box">'
           . '<h1>Connexion à la base de données requise</h1>'
           . '<p>Démarrez <strong>MySQL</strong> dans XAMPP, puis importez '
           . '<code>database/schema.sql</code> et <code>database/seed.sql</code> dans phpMyAdmin.</p>'
           . (APP_DEBUG ? '<p style="color:#C62828;font-size:13px">' . e($e->getMessage()) . '</p>' : '')
           . '</div></body></html>';
    }
}
