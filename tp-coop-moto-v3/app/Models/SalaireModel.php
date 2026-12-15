<?php
namespace App\Models;

use PDOException;

class SalaireModel extends BaseModel
{
    public function versementsMin(): array
    {
        return $this->all(
            'SELECT m.immatriculation AS moto, v.date_debut, v.montant
             FROM versement_min v JOIN moto m ON m.id_moto = v.id_moto
             ORDER BY m.immatriculation, v.date_debut DESC');
    }

    public function taux(): array
    {
        return $this->all('SELECT date_debut, taux_haut, taux_bas FROM param_salaire ORDER BY date_debut DESC');
    }

    /**
     * Q7 : une ligne par jour, livreur et moto. Tout le calcul est dans la vue v_salaire_jour (02_vues.sql) :
     * le minimum et les taux sont ceux EN VIGUEUR le jour de la tournée, donc le passé ne change jamais.
     */
    public function salaires(string $du, string $au): array
    {
        return $this->all(
            'SELECT s.jour, l.nom AS livreur, m.immatriculation AS moto, s.versement, s.minimum, s.taux, s.salaire
             FROM v_salaire_jour s
             JOIN livreur l ON l.id_livreur = s.id_livreur
             JOIN moto m ON m.id_moto = s.id_moto
             WHERE s.jour BETWEEN :du AND :au
             ORDER BY s.jour DESC, l.nom', ['du' => $du, 'au' => $au]);
    }

    /**
     * Nouveau versement minimum. Refusé s'il existe déjà une tournée de cette moto à partir de la date :
     * cela changerait des salaires déjà calculés.
     */
    public function ajouterVersementMin(int $moto, string $date, $montant): ?string
    {
        if (!$moto || !strtotime($date))             return 'Moto ou date invalide.';
        if (!is_numeric($montant) || $montant < 0)   return 'Montant invalide.';
        if ($this->value('SELECT COUNT(*) FROM tournee WHERE id_moto = :m AND DATE(date_debut) >= :d',
                ['m' => $moto, 'd' => $date]) > 0)
            return 'Refusé : cette moto a déjà des tournées à partir de cette date, leurs salaires changeraient. Choisissez une date plus tardive.';
        try {
            $this->run('INSERT INTO versement_min (id_moto, date_debut, montant) VALUES (:m, :d, :a)',
                       ['m' => $moto, 'd' => $date, 'a' => $montant]);
        } catch (PDOException $ex) {
            // 1062 = doublon (clé primaire id_moto + date_debut) ; autre erreur = moto inexistante
            return ($ex->errorInfo[1] ?? 0) == 1062 ? 'Un minimum existe déjà pour cette moto à cette date.' : 'Moto inexistante.';
        }
        return null;
    }

    /** Nouveaux pourcentages (en %, ex. 30 et 10). Même protection de l'historique. */
    public function ajouterTaux(string $date, $haut, $bas): ?string
    {
        if (!strtotime($date))                                                                          return 'Date invalide.';
        if (!is_numeric($haut) || !is_numeric($bas) || $haut < 0 || $haut > 100 || $bas < 0 || $bas > 100)
            return 'Les pourcentages doivent être compris entre 0 et 100.';
        if ($this->value('SELECT COUNT(*) FROM tournee WHERE DATE(date_debut) >= :d', ['d' => $date]) > 0)
            return 'Refusé : des tournées existent déjà à partir de cette date, leurs salaires changeraient. Choisissez une date après la dernière tournée.';
        try {
            $this->run('INSERT INTO param_salaire (date_debut, taux_haut, taux_bas) VALUES (:d, :h, :b)',
                       ['d' => $date, 'h' => $haut / 100, 'b' => $bas / 100]);
        } catch (PDOException $ex) {
            return 'Des pourcentages existent déjà à cette date.';
        }
        return null;
    }
}
