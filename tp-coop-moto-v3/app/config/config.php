<?php
// Paramètres de l'application.
// Valeurs par défaut de MAMP : MySQL sur le port 8889, utilisateur root, mot de passe root.
// Si vous avez changé ces réglages dans MAMP, modifiez-les ici, ou passez des variables d'environnement.
$hote = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '8889';
$base = getenv('DB_NAME') ?: 'coop_livraison';

return [
    'db_dsn'     => "mysql:host=$hote;port=$port;dbname=$base;charset=utf8mb4",
    'db_user'    => getenv('DB_USER') ?: 'root',
    'db_pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'root',
    'views_path' => __DIR__ . '/../views',
];
