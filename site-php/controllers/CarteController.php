<?php
declare(strict_types=1);

/**
 * Contrôleur de la carte interactive et de son API JSON (véhicules en temps réel depuis MySQL).
 */
final class CarteController extends BaseController
{
    public function index(): void
    {
        $vehiculeModel = new Vehicule();

        $this->render('carte/index', [
            'pageTitle'     => 'RoueLibre — ' . tr('Carte interactive', 'Interactive map'),
            'activePage'    => 'carte',
            'stats'         => $vehiculeModel->getStats(),
            'filterOptions' => $vehiculeModel->getFilterOptions(),
            'useLeaflet'    => true,
        ]);
    }

    /**
     * GET ?page=api/vehicules : retourne les véhicules disponibles filtrés en JSON.
     */
    public function apiList(): void
    {
        $vehiculeModel = new Vehicule();
        $filters = [
            'marque'         => $_GET['marque'] ?? '',
            'modele'         => $_GET['modele'] ?? '',
            'motorisation'   => $_GET['motorisation'] ?? '',
            'tarif'          => $_GET['tarif'] ?? '',
            'arrondissement' => $_GET['arrondissement'] ?? '',
            'q'              => $_GET['q'] ?? '',
        ];

        $vehicules = $vehiculeModel->listAvailable($filters);
        $this->json([
            'ok'        => true,
            'count'     => count($vehicules),
            'vehicules' => $vehicules,
        ]);
    }

    /**
     * GET ?page=api/vehicule&id=1 : retourne le détail d'un véhicule précis.
     */
    public function apiShow(): void
    {
        $id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            $this->json(['ok' => false, 'error' => tr('Identifiant invalide.', 'Invalid ID.')], 400);
            return;
        }

        $vehicule = (new Vehicule())->findById($id);
        if (!$vehicule) {
            $this->json(['ok' => false, 'error' => tr('Véhicule introuvable.', 'Vehicle not found.')], 404);
            return;
        }

        $this->json(['ok' => true, 'vehicule' => $vehicule]);
    }
}
