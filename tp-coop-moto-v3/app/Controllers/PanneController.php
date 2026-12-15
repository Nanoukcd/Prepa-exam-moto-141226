<?php
namespace App\Controllers;

use App\Models\PanneModel;
use App\Models\TourneeModel;
use Flight;

class PanneController
{
    public function index(): void
    {
        $q = Flight::request()->query;
        $date = $q->date ?: date('Y-m-d');
        $mois = $q->mois ?: date('Y-m');
        $model = new PanneModel(Flight::db());
        Flight::render('pannes', [
            'date'        => $date,
            'mois'        => $mois,
            'disponibles' => $model->disponibles($date),
            'taux'        => $model->tauxMensuel($mois),
            'pannes'      => $model->liste(),
            'motos'       => (new TourneeModel(Flight::db()))->motos(),
        ]);
    }

    public function ajouter(): void
    {
        $d = Flight::request()->data;
        $fin = trim((string) $d->date_fin) !== '' ? (string) $d->date_fin : null;   // fin vide = panne en cours
        $erreur = (new PanneModel(Flight::db()))->ajouter((int) $d->id_moto, (string) $d->date_debut, $fin);
        retour('/pannes', $erreur, 'Panne enregistrée.');
    }

    public function cloturer(): void
    {
        $d = Flight::request()->data;
        $erreur = (new PanneModel(Flight::db()))->cloturer((int) $d->id_panne, (string) $d->date_fin);
        retour('/pannes', $erreur, 'Panne terminée.');
    }
}
