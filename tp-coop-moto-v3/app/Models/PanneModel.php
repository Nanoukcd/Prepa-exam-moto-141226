<?php
namespace App\Models;

use PDOException;

class PanneModel extends BaseModel
{
    /** Pannes enregistrées (les plus récentes d'abord). */
    public function liste(): array
    {
        return $this->all(
            'SELECT p.id_panne, m.immatriculation AS moto, p.date_debut, p.date_fin
             FROM panne p JOIN moto m ON m.id_moto = p.id_moto ORDER BY p.date_debut DESC');
    }

    /** Q5 : motos sans panne couvrant la date (LEFT JOIN, puis on garde celles où aucune panne n'a été trouvée). */
    public function disponibles(string $jour): array
    {
        return $this->all(
            'SELECT m.immatriculation AS moto
             FROM moto m
             LEFT JOIN panne p ON p.id_moto = m.id_moto
                              AND p.date_debut <= :j1
                              AND (p.date_fin IS NULL OR p.date_fin >= :j2)
             WHERE p.id_panne IS NULL
             ORDER BY m.immatriculation', ['j1' => $jour, 'j2' => $jour]);
    }

    /** Q6 : taux de pannes (%) du mois "AAAA-MM" pour chaque moto, plafonné à 100. */
    public function tauxMensuel(string $mois): array
    {
        $debut = $mois . '-01';
        $fin = date('Y-m-t', strtotime($debut));
        return $this->all(
            'SELECT m.immatriculation AS moto,
                    LEAST(100, COALESCE(SUM(
                        DATEDIFF(LEAST(COALESCE(p.date_fin, CURDATE()), :fin1), GREATEST(p.date_debut, :debut1)) + 1
                    ), 0) / 25 * 100) AS taux
             FROM moto m
             LEFT JOIN panne p ON p.id_moto = m.id_moto
                              AND p.date_debut <= :fin2
                              AND COALESCE(p.date_fin, CURDATE()) >= :debut2
             GROUP BY m.id_moto, m.immatriculation ORDER BY m.immatriculation',
            ['fin1' => $fin, 'fin2' => $fin, 'debut1' => $debut, 'debut2' => $debut]);
    }

    /** Ajoute une panne (date de fin facultative = panne en cours). Renvoie une erreur ou null. */
    public function ajouter(int $moto, string $debut, ?string $fin): ?string
    {
        if (!$moto || !strtotime($debut))                          return 'Moto ou date de début invalide.';
        if ($fin !== null && (!strtotime($fin) || $fin < $debut))  return 'La date de fin doit être après le début.';
        // Chevauchement avec une autre panne de la même moto (sinon les jours seraient comptés deux fois)
        if ($this->value(
                "SELECT COUNT(*) FROM panne WHERE id_moto = :m AND date_debut <= :fin AND COALESCE(date_fin, '9999-12-31') >= :debut",
                ['m' => $moto, 'fin' => $fin ?? '9999-12-31', 'debut' => $debut]) > 0)
            return 'Cette moto a déjà une panne qui chevauche cette période.';
        try {
            $this->run('INSERT INTO panne (id_moto, date_debut, date_fin) VALUES (:m, :d, :f)',
                       ['m' => $moto, 'd' => $debut, 'f' => $fin]);
        } catch (PDOException $ex) {
            return 'Moto inexistante.';
        }
        return null;
    }

    /** Termine une panne en cours (date_fin NULL). */
    public function cloturer(int $id, string $fin): ?string
    {
        if (!strtotime($fin)) return 'Date invalide.';
        $n = $this->run('UPDATE panne SET date_fin = :f WHERE id_panne = :id AND date_fin IS NULL AND date_debut <= :f2',
                        ['f' => $fin, 'id' => $id, 'f2' => $fin]);
        return $n ? null : 'Panne introuvable, déjà terminée, ou date antérieure au début.';
    }
}
