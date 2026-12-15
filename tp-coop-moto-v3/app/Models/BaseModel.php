<?php
namespace App\Models;

use PDO;

/** Base des modèles : reçoit la connexion et fournit trois aides pour les requêtes préparées. */
abstract class BaseModel
{
    public function __construct(protected PDO $db) {}

    /** Plusieurs lignes. Les valeurs passent dans $params, jamais collées dans le SQL. */
    protected function all(string $sql, array $params = []): array
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Une seule valeur (première colonne de la première ligne). */
    protected function value(string $sql, array $params = [])
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchColumn();
    }

    /** INSERT / UPDATE : nombre de lignes touchées. */
    protected function run(string $sql, array $params = []): int
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->rowCount();
    }
}
