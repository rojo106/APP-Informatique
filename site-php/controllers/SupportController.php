<?php
declare(strict_types=1);

/**
 * Contrôleur du formulaire Contact global (enregistrement réel en BDD MySQL).
 */
final class SupportController extends BaseController
{
    public function apiContact(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->json(['ok' => false, 'error' => 'Method Not Allowed'], 405);
            return;
        }

        $raw = file_get_contents('php://input');
        $data = is_string($raw) && str_starts_with(trim($raw), '{')
            ? (json_decode($raw, true) ?: [])
            : $_POST;

        $csrf = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!$this->verifyCsrf(is_string($csrf) ? $csrf : null)) {
            $this->json([
                'ok'    => false,
                'error' => tr('Session expirée, veuillez actualiser la page.', 'Session expired, please refresh the page.'),
            ], 403);
            return;
        }

        $nom       = trim((string)($data['nom'] ?? ''));
        $email     = trim((string)($data['email'] ?? ''));
        $categorie = trim((string)($data['categorie'] ?? 'other'));
        $objet     = trim((string)($data['objet'] ?? ''));
        $message   = trim((string)($data['message'] ?? ''));

        $allowedCats = ['', 'account', 'booking', 'car', 'return', 'other'];
        if (!in_array($categorie, $allowedCats, true)) {
            $categorie = 'other';
        }

        if ($nom === '' || mb_strlen($nom) > 120) {
            $this->json(['ok' => false, 'error' => tr('Veuillez indiquer votre nom.', 'Please enter your name.')], 422);
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
            $this->json(['ok' => false, 'error' => tr('Adresse e-mail invalide.', 'Invalid email address.')], 422);
            return;
        }
        if ($objet === '' || mb_strlen($objet) > 140) {
            $this->json(['ok' => false, 'error' => tr('Veuillez renseigner un objet (140 caractères max.).', 'Please enter a subject (max 140 characters).')], 422);
            return;
        }
        if ($message === '' || mb_strlen($message) > 2000) {
            $this->json(['ok' => false, 'error' => tr('Veuillez saisir votre message (2000 caractères max.).', 'Please write your message (max 2000 characters).')], 422);
            return;
        }

        $ticketId = (new Support())->createVisitorRequest($nom, $email, $categorie, $objet, $message);

        $this->json([
            'ok'        => true,
            'ticket_id' => $ticketId,
            'reference' => sprintf('TK-%04d', $ticketId),
            'message'   => tr(
                'Votre demande a bien été enregistrée. Notre équipe vous répondra par e-mail.',
                'Your request has been saved. Our team will reply by email.'
            ),
        ], 201);
    }
}
