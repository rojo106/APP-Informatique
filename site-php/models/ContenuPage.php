<?php
declare(strict_types=1);

/**
 * Modèle ContenuPage : gère les contenus dynamiques (FAQ, CGU, Mentions, Confidentialité).
 * Modifiable depuis le back-office (fonctionnalité F18 / CU12).
 */
final class ContenuPage extends BaseModel
{
    /**
     * Récupère tous les blocs actifs d'une page, triés par ordre.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getByPage(string $page): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, page, groupe_fr, groupe_en, titre_fr, titre_en, contenu_fr, contenu_en, ordre, updated_at
             FROM contenus_page
             WHERE page = :page AND actif = 1
             ORDER BY ordre ASC, id ASC'
        );
        $stmt->execute([':page' => $page]);
        return $stmt->fetchAll();
    }

    /**
     * Recherche plein texte (LIKE) dans la FAQ en base de données.
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchFaq(string $query): array
    {
        $q = trim($query);
        if ($q === '') {
            return $this->getByPage('faq');
        }

        $words = preg_split('/\s+/u', $q) ?: [];
        $sql = 'SELECT id, groupe_fr, groupe_en, titre_fr, titre_en, contenu_fr, contenu_en, ordre
                FROM contenus_page
                WHERE page = \'faq\' AND actif = 1';
        $params = [];

        foreach ($words as $idx => $word) {
            if ($word === '') {
                continue;
            }
            $k1 = ":w{$idx}a";
            $k2 = ":w{$idx}b";
            $k3 = ":w{$idx}c";
            $k4 = ":w{$idx}d";
            $like = '%' . $word . '%';
            $sql .= " AND (titre_fr LIKE {$k1} OR contenu_fr LIKE {$k2} OR titre_en LIKE {$k3} OR contenu_en LIKE {$k4})";
            $params[$k1] = $like;
            $params[$k2] = $like;
            $params[$k3] = $like;
            $params[$k4] = $like;
        }

        $sql .= ' ORDER BY ordre ASC, id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Retourne une sélection de questions clés pour la page d'accueil.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getHomeFaq(): array
    {
        $keywords = [
            'conditions pour réserver',
            'types de véhicules',
            'assurance est-elle incluse',
            'durée maximale',
            'trouver une voiture',
            'terminer un trajet',
        ];
        $all = $this->getByPage('faq');
        $picked = [];
        foreach ($keywords as $kw) {
            foreach ($all as $item) {
                if (mb_stripos($item['titre_fr'], $kw) !== false) {
                    $picked[] = $item;
                    break;
                }
            }
        }
        return $picked ?: array_slice($all, 0, 6);
    }
}
