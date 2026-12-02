<?php

declare(strict_types=1);

/**
 * Routeur du petit serveur de pannes des tests navigateur (D5), lancé par ServeurPannes sur un autre port que l'application.
 * Il répond comme une application en panne : erreur interne, réponse coupée, réponse qui n'arrive jamais.
 * Les en-têtes CORS et la réponse à la requête préalable OPTIONS sont nécessaires : la page est servie par un autre port.
 */
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');
header('Access-Control-Allow-Methods: *');

if ('OPTIONS' === $_SERVER['REQUEST_METHOD']) {
    http_response_code(204);

    return true;
}

$adresse = $_SERVER['REQUEST_URI'] ?? '';
$chemin = is_string($adresse) ? parse_url($adresse, \PHP_URL_PATH) : null;

if ('/erreur-500' === $chemin) {
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html><body><h1>Erreur interne</h1></body></html>';

    return true;
}

if ('/coupee' === $chemin) {
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Length: 100000');
    echo '<!DOCTYPE html><html><body>début de réponse';
    flush();
    exit;
}

if ('/fige' === $chemin) {
    sleep(600);

    return true;
}

http_response_code(404);

return true;
