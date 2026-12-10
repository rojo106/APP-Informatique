<?php
declare(strict_types=1);

/**
 * Contrôleur de la page d'accueil (statistiques, modèles et mini-FAQ depuis MySQL).
 */
final class HomeController extends BaseController
{
    public function index(): void
    {
        $vehiculeModel = new Vehicule();
        $contenuModel  = new ContenuPage();

        $stats    = $vehiculeModel->getStats();
        $featured = $vehiculeModel->getFeaturedModels();
        $homeFaq  = $contenuModel->getHomeFaq();

        $this->render('home/index', [
            'pageTitle'   => 'RoueLibre — ' . tr('Accueil', 'Home'),
            'activePage'  => 'accueil',
            'stats'       => $stats,
            'featured'    => $featured,
            'homeFaq'     => $homeFaq,
        ]);
    }
}
