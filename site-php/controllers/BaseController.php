<?php
declare(strict_types=1);

/**
 * Contrôleur de base (rendu de vue dans le layout principal, réponses JSON, CSRF).
 */
abstract class BaseController
{
    /**
     * Rend une vue PHP à l'intérieur du layout principal.
     *
     * @param array<string, mixed> $data
     */
    protected function render(string $view, array $data = [], int $statusCode = 200): void
    {
        http_response_code($statusCode);
        extract($data, EXTR_SKIP);

        $viewFile = APP_ROOT . '/views/' . ltrim($view, '/') . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException("Vue introuvable : {$view}");
        }

        ob_start();
        require $viewFile;
        $content = (string)ob_get_clean();

        require APP_ROOT . '/views/layouts/main.php';
    }

    /**
     * Envoie une réponse JSON propre (API interne AJAX/Fetch).
     *
     * @param array<string, mixed> $payload
     */
    protected function json(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Vérifie la validité du jeton CSRF sur les requêtes POST.
     */
    protected function verifyCsrf(?string $token): bool
    {
        return is_string($token)
            && !empty($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}
