<?php
declare(strict_types=1);

/**
 * Contrôleur des pages informatives chargées depuis MySQL (`contenus_page`).
 */
final class InfoController extends BaseController
{
    public function faq(): void
    {
        $query = trim((string)($_GET['q'] ?? ''));
        $items = (new ContenuPage())->searchFaq($query);

        // Regroupement par catégorie (dans la langue active)
        $groups = [];
        foreach ($items as $row) {
            $label = APP_LANG === 'en'
                ? ($row['groupe_en'] ?: 'General')
                : ($row['groupe_fr'] ?: 'Général');
            $groups[$label][] = $row;
        }

        $this->render('info/faq', [
            'pageTitle'   => 'RoueLibre — ' . tr('Questions fréquentes', 'Frequently asked questions'),
            'activePage'  => 'faq',
            'groups'      => $groups,
            'totalItems'  => count($items),
            'searchQuery' => $query,
        ]);
    }

    /**
     * GET ?page=api/faq&q=... : recherche dynamique dans la FAQ côté serveur (MySQL).
     */
    public function apiFaqSearch(): void
    {
        $query = trim((string)($_GET['q'] ?? ''));
        $items = (new ContenuPage())->searchFaq($query);
        $this->json([
            'ok'    => true,
            'count' => count($items),
            'items' => $items,
        ]);
    }

    public function cgu(): void
    {
        $this->renderLegal(
            'cgu',
            tr('Conditions générales d’utilisation', 'Terms of use'),
            tr('Consultez les règles d’utilisation de RoueLibre.', 'Read the rules for using RoueLibre.')
        );
    }

    public function mentions(): void
    {
        $this->renderLegal(
            'mentions',
            tr('Mentions légales', 'Legal notice'),
            tr('Informations relatives à l’édition et au fonctionnement du site.', 'Information about the site’s publisher and operation.'),
            true
        );
    }

    public function confidentialite(): void
    {
        $this->renderLegal(
            'confidentialite',
            tr('Politique de confidentialité', 'Privacy policy'),
            tr('Découvrez quelles données sont utilisées et à quelles fins.', 'Find out which data is used and for what purposes.')
        );
    }

    public function comingSoon(string $module): void
    {
        $labels = [
            'connexion'   => [
                tr('Connexion / Inscription', 'Sign in / Register'),
                tr('L’authentification sans mot de passe (code unique par e-mail) et le dépôt de permis seront branchés en base de données dans le Lot 2.', 'Passwordless sign-in (one-time email code) and driving licence upload will be connected to the database in Phase 2.'),
            ],
            'assistance'  => [
                tr('Assistance & messagerie', 'Support & messaging'),
                tr('Vous pouvez déjà envoyer un message enregistré en base de données grâce au bouton CONTACT en bas à droite. Le suivi de fil complet arrive dans le Lot 3.', 'You can already send a message saved directly in the database using the CONTACT button at the bottom right. Full threaded chat arrives in Phase 3.'),
            ],
            'compte'      => [
                tr('Mon compte', 'My account'),
                tr('L’espace personnel (profil, statut du permis et historique des trajets en BDD) sera activé avec la connexion dans le Lot 2.', 'Your personal area (profile, licence status and database trip history) will be activated with sign-in in Phase 2.'),
            ],
        ];
        $info = $labels[$module] ?? [tr('Module en cours', 'Module in progress'), tr('Ce module est en cours d’intégration.', 'This module is currently being integrated.')];

        $this->render('info/coming_soon', [
            'pageTitle'   => 'RoueLibre — ' . $info[0],
            'activePage'  => $module,
            'heading'     => $info[0],
            'description' => $info[1],
        ]);
    }

    private function renderLegal(string $pageKey, string $heading, string $lead, bool $showLicenceLink = false): void
    {
        $sections = (new ContenuPage())->getByPage($pageKey);
        $this->render('info/legal', [
            'pageTitle'       => 'RoueLibre — ' . $heading,
            'activePage'      => $pageKey,
            'heading'         => $heading,
            'lead'            => $lead,
            'sections'        => $sections,
            'showLicenceLink' => $showLicenceLink,
        ]);
    }
}
