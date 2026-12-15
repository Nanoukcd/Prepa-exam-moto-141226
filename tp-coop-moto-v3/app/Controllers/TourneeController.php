<?php
namespace App\Controllers;

use App\Models\TourneeModel;
use Flight;

class TourneeController
{
    public function jour(): void
    {
        $model = new TourneeModel(Flight::db());
        $jour = Flight::request()->query->date ?: $model->dernierJour();
        Flight::render('jour', ['jour' => $jour, 'lignes' => $model->listeDuJour($jour)]);
    }

    public function benefices(): void
    {
        $model = new TourneeModel(Flight::db());
        Flight::render('benefices', [
            'parMoto'   => $model->beneficeParMoto(),
            'parJour'   => $model->beneficeParJour(),
            'rentables' => $model->plusRentables(),
        ]);
    }

    public function saisie(): void
    {
        $model = new TourneeModel(Flight::db());
        Flight::render('saisie', [
            'motos' => $model->motos(), 'livreurs' => $model->livreurs(), 'trajets' => $model->trajets(),
        ]);
    }

    public function ajouter(): void
    {
        $erreur = (new TourneeModel(Flight::db()))->ajouter((array) Flight::request()->data->getData());
        retour($erreur ? '/saisie' : '/', $erreur, 'Tournée enregistrée.');
    }
}
