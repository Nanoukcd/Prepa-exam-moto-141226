<?php
namespace App\Controllers;

use App\Models\SalaireModel;
use App\Models\TourneeModel;
use Flight;

class SalaireController
{
    public function index(): void
    {
        $q = Flight::request()->query;
        $model = new SalaireModel(Flight::db());
        Flight::render('salaires', [
            'du' => $q->du ?: '', 'au' => $q->au ?: '',
            'salaires' => $model->salaires($q->du ?: '2000-01-01', $q->au ?: '2999-12-31'),
            'minimums' => $model->versementsMin(),
            'taux'     => $model->taux(),
            'motos'    => (new TourneeModel(Flight::db()))->motos(),
        ]);
    }

    public function ajouterVersementMin(): void
    {
        $d = Flight::request()->data;
        $erreur = (new SalaireModel(Flight::db()))->ajouterVersementMin((int) $d->id_moto, (string) $d->date_debut, $d->montant);
        retour('/salaires', $erreur, 'Versement minimum enregistré.');
    }

    public function ajouterTaux(): void
    {
        $d = Flight::request()->data;
        $erreur = (new SalaireModel(Flight::db()))->ajouterTaux((string) $d->date_debut, $d->taux_haut, $d->taux_bas);
        retour('/salaires', $erreur, 'Pourcentages enregistrés.');
    }
}
