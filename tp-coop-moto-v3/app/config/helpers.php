<?php
// Petites fonctions utilisées par les vues et les contrôleurs.

/** Échappe le HTML (protège contre la faille XSS à l'affichage). */
function e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

/**
 * Construit un lien interne qui marche même si le projet n'est pas à la racine du serveur
 * (ex. http://localhost:8888/tp-coop-moto/public/). url('/benefices') -> '/benefices' ou '/tp-coop-moto/public/benefices'.
 */
function url(string $chemin): string
{
    return rtrim(Flight::request()->base, '/') . $chemin;
}

/** Redirige vers une page avec un message d'erreur (?err=) ou de succès (?msg=). */
function retour(string $page, ?string $erreur, string $succes): void
{
    Flight::redirect($page . '?' . ($erreur ? 'err=' . urlencode($erreur) : 'msg=' . urlencode($succes)));
}
