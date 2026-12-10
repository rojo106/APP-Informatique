<?php
declare(strict_types=1);

/**
 * Modèle Support : enregistre les demandes Contact globales en base de données
 * (conversations + messages + notifications pour le back-office).
 */
final class Support extends BaseModel
{
    /**
     * Crée une nouvelle conversation visiteur + son premier message + une notification admin.
     */
    public function createVisitorRequest(
        string $nom,
        string $email,
        string $categorie,
        string $objet,
        string $message
    ): int {
        $this->db->beginTransaction();
        try {
            $parts = preg_split('/\s+/u', trim($nom), 2) ?: [$nom];
            $prenom = $parts[0] ?? '';
            $nomFamille = $parts[1] ?? $prenom;

            $stmtConv = $this->db->prepare(
                'INSERT INTO conversations
                 (type_conversation, categorie, objet, statut, nom_visiteur, prenom_visiteur, email_visiteur)
                 VALUES (\'visiteur\', :categorie, :objet, \'ouvert\', :nom, :prenom, :email)'
            );
            $stmtConv->execute([
                ':categorie' => $categorie !== '' ? $categorie : 'other',
                ':objet'     => $objet,
                ':nom'       => mb_substr($nomFamille, 0, 80),
                ':prenom'    => mb_substr($prenom, 0, 80),
                ':email'     => $email,
            ]);
            $convId = (int)$this->db->lastInsertId();

            $stmtMsg = $this->db->prepare(
                'INSERT INTO messages (conversation_id, auteur_type, contenu, lu, canal)
                 VALUES (:conv_id, \'visiteur\', :contenu, 0, \'email\')'
            );
            $stmtMsg->execute([
                ':conv_id' => $convId,
                ':contenu' => $message,
            ]);
            $msgId = (int)$this->db->lastInsertId();

            $stmtNotif = $this->db->prepare(
                'INSERT INTO notifications (type_notif, priorite, statut, message_id)
                 VALUES (\'message\', \'normale\', \'a_etudier\', :msg_id)'
            );
            $stmtNotif->execute([':msg_id' => $msgId]);

            $this->db->commit();
            return $convId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
