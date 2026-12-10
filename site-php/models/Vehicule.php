<?php
declare(strict_types=1);

/**
 * Modèle Vehicule : accès aux véhicules stockés en base de données.
 */
final class Vehicule extends BaseModel
{
    /**
     * Retourne les véhicules disponibles filtrés (requête préparée PDO).
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function listAvailable(array $filters = []): array
    {
        $sql = 'SELECT id, marque, modele, categorie_fr, categorie_en, immatriculation,
                       motorisation, transmission, autonomie_km, places, tarif_minute,
                       assurance_incluse, duree_max_heures, adresse, arrondissement,
                       latitude, longitude, photo_url, etat
                FROM vehicules
                WHERE etat = :etat';
        $params = [':etat' => 'disponible'];

        if (!empty($filters['marque'])) {
            $sql .= ' AND marque = :marque';
            $params[':marque'] = trim((string)$filters['marque']);
        }

        if (!empty($filters['modele'])) {
            $sql .= ' AND modele = :modele';
            $params[':modele'] = trim((string)$filters['modele']);
        }

        if (!empty($filters['motorisation'])) {
            $mot = (string)$filters['motorisation'];
            if ($mot === 'electrique') {
                $sql .= ' AND motorisation = :mot';
                $params[':mot'] = 'electrique';
            } elseif ($mot === 'hybride') {
                $sql .= ' AND motorisation IN (\'hybride\', \'hybride_leger\')';
            } elseif ($mot === 'critair1') {
                $sql .= ' AND motorisation = :mot';
                $params[':mot'] = 'critair1';
            }
        }

        if (isset($filters['tarif']) && $filters['tarif'] !== '' && is_numeric($filters['tarif'])) {
            $sql .= ' AND tarif_minute = :tarif';
            $params[':tarif'] = (float)$filters['tarif'];
        }

        if (isset($filters['arrondissement']) && $filters['arrondissement'] !== '' && ctype_digit((string)$filters['arrondissement'])) {
            $arr = (int)$filters['arrondissement'];
            if ($arr >= 1 && $arr <= 20) {
                $sql .= ' AND arrondissement = :arr';
                $params[':arr'] = $arr;
            }
        }

        if (!empty($filters['q'])) {
            $sql .= ' AND (marque LIKE :q1 OR modele LIKE :q2 OR adresse LIKE :q3)';
            $like = '%' . trim((string)$filters['q']) . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $sql .= ' ORDER BY arrondissement ASC, id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Conversion des types numériques pour un JSON propre
        return array_map(static function (array $r): array {
            $r['id'] = (int)$r['id'];
            $r['autonomie_km'] = (int)$r['autonomie_km'];
            $r['places'] = (int)$r['places'];
            $r['tarif_minute'] = (float)$r['tarif_minute'];
            $r['assurance_incluse'] = (bool)$r['assurance_incluse'];
            $r['duree_max_heures'] = (int)$r['duree_max_heures'];
            $r['arrondissement'] = (int)$r['arrondissement'];
            $r['latitude'] = (float)$r['latitude'];
            $r['longitude'] = (float)$r['longitude'];
            return $r;
        }, $rows);
    }

    /**
     * Retourne un véhicule précis par son identifiant.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, marque, modele, categorie_fr, categorie_en, immatriculation,
                    motorisation, transmission, autonomie_km, places, tarif_minute,
                    assurance_incluse, duree_max_heures, adresse, arrondissement,
                    latitude, longitude, photo_url, etat
             FROM vehicules
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Retourne les modèles distincts pour le carrousel de la page d'accueil.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFeaturedModels(): array
    {
        $sql = 'SELECT marque, modele,
                       MIN(categorie_fr) AS categorie_fr,
                       MIN(categorie_en) AS categorie_en,
                       MIN(motorisation) AS motorisation,
                       MAX(autonomie_km) AS autonomie_km,
                       MIN(tarif_minute) AS tarif_min,
                       MIN(photo_url) AS photo_url,
                       SUM(etat = \'disponible\') AS nb_disponibles
                FROM vehicules
                GROUP BY marque, modele
                ORDER BY tarif_min ASC, marque ASC';
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Retourne les compteurs clés de la flotte (total, disponibles, électriques, hybrides).
     *
     * @return array<string, int>
     */
    public function getStats(): array
    {
        $sql = 'SELECT COUNT(*) AS total,
                       SUM(etat = \'disponible\') AS disponibles,
                       SUM(etat = \'disponible\' AND motorisation = \'electrique\') AS electriques,
                       SUM(etat = \'disponible\' AND motorisation IN (\'hybride\', \'hybride_leger\')) AS hybrides,
                       SUM(etat = \'indisponible\') AS indisponibles
                FROM vehicules';
        $row = $this->db->query($sql)->fetch() ?: [];
        return [
            'total'         => (int)($row['total'] ?? 0),
            'disponibles'   => (int)($row['disponibles'] ?? 0),
            'electriques'   => (int)($row['electriques'] ?? 0),
            'hybrides'      => (int)($row['hybrides'] ?? 0),
            'indisponibles' => (int)($row['indisponibles'] ?? 0),
        ];
    }

    /**
     * Retourne les listes d'options pour les filtres de la carte.
     *
     * @return array<string, array<int, mixed>>
     */
    public function getFilterOptions(): array
    {
        $marques = $this->db->query(
            'SELECT DISTINCT marque FROM vehicules WHERE etat = \'disponible\' ORDER BY marque ASC'
        )->fetchAll(PDO::FETCH_COLUMN);

        $modeles = $this->db->query(
            'SELECT DISTINCT marque, modele FROM vehicules WHERE etat = \'disponible\' ORDER BY modele ASC'
        )->fetchAll();

        $tarifs = $this->db->query(
            'SELECT DISTINCT tarif_minute FROM vehicules WHERE etat = \'disponible\' ORDER BY tarif_minute ASC'
        )->fetchAll(PDO::FETCH_COLUMN);

        return [
            'marques'         => $marques,
            'modeles'         => $modeles,
            'tarifs'          => array_map('floatval', $tarifs),
            'arrondissements' => range(1, 20),
        ];
    }
}
