<?php
use App\Controllers\PanneController;
use App\Controllers\SalaireController;
use App\Controllers\TourneeController;

// --- Pages d'affichage ---
Flight::route('GET /',          [TourneeController::class, 'jour']);        // Q1
Flight::route('GET /benefices', [TourneeController::class, 'benefices']);   // Q2, Q3, Q4
Flight::route('GET /pannes',    [PanneController::class,   'index']);       // Q5, Q6
Flight::route('GET /salaires',  [SalaireController::class, 'index']);       // Q7
Flight::route('GET /saisie',    [TourneeController::class, 'saisie']);

// --- Actions de saisie ---
Flight::route('POST /tournee',       [TourneeController::class, 'ajouter']);
Flight::route('POST /panne',         [PanneController::class,   'ajouter']);
Flight::route('POST /panne/fin',     [PanneController::class,   'cloturer']);
Flight::route('POST /versement-min', [SalaireController::class, 'ajouterVersementMin']);
Flight::route('POST /taux',          [SalaireController::class, 'ajouterTaux']);
