<?php
require __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../app/config/config.php';
require __DIR__ . '/../app/config/helpers.php';

// Connexion à la base, créée à la première utilisation puis partagée : Flight::db()
Flight::register('db', PDO::class, [$config['db_dsn'], $config['db_user'], $config['db_pass']], function (PDO $pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
});
Flight::set('flight.views.path', $config['views_path']);

require __DIR__ . '/../app/config/routes.php';

Flight::start();
