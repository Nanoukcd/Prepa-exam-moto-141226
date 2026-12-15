<?php
namespace App\Models;

use PDOException;

class TourneeModel extends BaseModel
{
    // --- Listes pour les formulaires ---
    public function motos(): array    { return $this->all('SELECT id_moto, immatriculation FROM moto ORDER BY immatriculation'); }
    public function livreurs(): array { return $this->all('SELECT id_livreur, nom FROM livreur ORDER BY nom'); }
    public function trajets(): array
    {
        return $this->all(
            'SELECT t.id_trajet, d.nom AS depot, z.nom AS zone, t.distance_km
             FROM trajet t JOIN depot d ON d.id_depot = t.id_depot JOIN zone z ON z.id_zone = t.id_zone
             ORDER BY d.nom, z.nom');
    }

    /** Dernier jour ayant des tournées (jour affiché par défaut). */
    public function dernierJour(): string
    {
        return (string) ($this->value('SELECT DATE(MAX(date_debut)) FROM tournee') ?: date('Y-m-d'));
    }

    /** Q1 : une ligne par jour, moto et livreur. */
    public function listeDuJour(string $jour): array
    {
        return $this->all(
            'SELECT DATE(t.date_debut) AS jour, m.immatriculation AS moto, l.nom AS livreur,
                    SUM(tr.distance_km) AS km, SUM(t.recette) AS recette, SUM(t.carburant) AS carburant
             FROM tournee t
             JOIN moto m ON m.id_moto = t.id_moto
             JOIN livreur l ON l.id_livreur = t.id_livreur
             JOIN trajet tr ON tr.id_trajet = t.id_trajet
             WHERE DATE(t.date_debut) = :jour
             GROUP BY DATE(t.date_debut), m.id_moto, m.immatriculation, l.id_livreur, l.nom
             ORDER BY m.immatriculation', ['jour' => $jour]);
    }

    /** Q2 : bénéfice par moto (les motos sans tournée apparaissent avec 0). */
    public function beneficeParMoto(): array
    {
        return $this->all(
            'SELECT m.immatriculation AS moto, COALESCE(SUM(t.recette - t.carburant), 0) AS benefice
             FROM moto m LEFT JOIN tournee t ON t.id_moto = m.id_moto
             GROUP BY m.id_moto, m.immatriculation ORDER BY m.immatriculation');
    }

    /** Q3 : bénéfice par jour. */
    public function beneficeParJour(): array
    {
        return $this->all(
            'SELECT DATE(date_debut) AS jour, SUM(recette - carburant) AS benefice
             FROM tournee GROUP BY DATE(date_debut) ORDER BY jour DESC');
    }

    /** Q4 : tournées les plus rentables de chaque jour (ex æquo inclus). Utilise les vues de 02_vues.sql. */
    public function plusRentables(): array
    {
        return $this->all(
            'SELECT b.jour, b.id_tournee, m.immatriculation AS moto, l.nom AS livreur, b.benefice
             FROM v_benefice_tournee b
             JOIN v_benefice_max_jour mx ON mx.jour = b.jour AND mx.benefice_max = b.benefice
             JOIN moto m ON m.id_moto = b.id_moto
             JOIN livreur l ON l.id_livreur = b.id_livreur
             ORDER BY b.jour DESC, b.id_tournee');
    }

    /**
     * Enregistre une tournée après contrôles. Renvoie un message d'erreur, ou null si tout est bon.
     * Règles : dates cohérentes, montants positifs, pas de chevauchement (moto ou livreur), moto non en panne,
     * une moto n'a qu'un seul livreur par jour (sinon le "versement de la moto" serait ambigu).
     */
    public function ajouter(array $d): ?string
    {
        $moto = (int) ($d['id_moto'] ?? 0);
        $livreur = (int) ($d['id_livreur'] ?? 0);
        $trajet = (int) ($d['id_trajet'] ?? 0);
        $debut = str_replace('T', ' ', trim((string) ($d['date_debut'] ?? '')));
        $fin = str_replace('T', ' ', trim((string) ($d['date_fin'] ?? '')));
        $recette = $d['recette'] ?? '';
        $carburant = $d['carburant'] ?? '';

        if (!$moto || !$livreur || !$trajet)             return 'Choisissez une moto, un livreur et un trajet.';
        if (!strtotime($debut) || !strtotime($fin))      return 'Dates invalides.';
        if (strtotime($fin) <= strtotime($debut))        return 'La fin doit être après le début.';
        if (!is_numeric($recette) || $recette < 0)       return 'Recette invalide (nombre positif attendu).';
        if (!is_numeric($carburant) || $carburant < 0)   return 'Carburant invalide (nombre positif attendu).';

        $jour = date('Y-m-d', strtotime($debut));

        if ($this->value('SELECT COUNT(*) FROM tournee WHERE id_moto = :m AND date_debut < :f AND date_fin > :d',
                ['m' => $moto, 'f' => $fin, 'd' => $debut]) > 0)
            return 'Cette moto a déjà une tournée sur ce créneau.';
        if ($this->value('SELECT COUNT(*) FROM tournee WHERE id_livreur = :l AND date_debut < :f AND date_fin > :d',
                ['l' => $livreur, 'f' => $fin, 'd' => $debut]) > 0)
            return 'Ce livreur a déjà une tournée sur ce créneau.';
        if ($this->value('SELECT COUNT(*) FROM panne WHERE id_moto = :m AND date_debut <= :j1 AND (date_fin IS NULL OR date_fin >= :j2)',
                ['m' => $moto, 'j1' => $jour, 'j2' => $jour]) > 0)
            return 'Cette moto est en panne ce jour-là.';
        if ($this->value('SELECT COUNT(*) FROM tournee WHERE id_moto = :m AND DATE(date_debut) = :j AND id_livreur <> :l',
                ['m' => $moto, 'j' => $jour, 'l' => $livreur]) > 0)
            return 'Un autre livreur a déjà utilisé cette moto ce jour-là.';

        try {
            $this->run(
                'INSERT INTO tournee (id_moto, id_livreur, id_trajet, date_debut, date_fin, recette, carburant)
                 VALUES (:m, :l, :t, :d, :f, :r, :c)',
                ['m' => $moto, 'l' => $livreur, 't' => $trajet, 'd' => $debut, 'f' => $fin, 'r' => $recette, 'c' => $carburant]);
        } catch (PDOException $ex) {
            return 'Enregistrement refusé : moto, livreur ou trajet inexistant.';
        }
        return null;
    }
}
