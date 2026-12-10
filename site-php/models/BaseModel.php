<?php
declare(strict_types=1);

/**
 * Classe mère de tous les modèles MVC (partage l'instance PDO).
 */
abstract class BaseModel
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }
}
