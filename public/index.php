<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Config;
use App\Controller\AuthController;
use App\Controller\PageController;
use App\Controller\PartieController;
use App\Controller\ProfilController;
use App\Controller\SalonController;
use App\Router;
use App\Session;
use App\Vue;

Config::charger(__DIR__ . '/../.env');

// en production : rien d'affiche, tout dans le journal
error_reporting(E_ALL);
ini_set('display_errors', Config::prod() ? '0' : '1');
ini_set('log_errors', '1');

header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
if (Config::prod()) {
    header('Strict-Transport-Security: max-age=31536000');
}

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    $message = Config::prod() ? 'Une erreur est survenue, réessaie plus tard.' : $e->getMessage();
    Vue::afficher('erreur', ['message' => $message], 'Erreur');
});

Session::demarrer();

$routeur = new Router();
$routeur->get('/', [AuthController::class, 'accueil']);
$routeur->post('/connexion', [AuthController::class, 'connexion']);
$routeur->get('/inscription', [AuthController::class, 'formulaireInscription']);
$routeur->post('/inscription', [AuthController::class, 'inscription']);
$routeur->post('/deconnexion', [AuthController::class, 'deconnexion']);
$routeur->get('/mot-de-passe-oublie', [AuthController::class, 'formulaireOubli']);
$routeur->post('/mot-de-passe-oublie', [AuthController::class, 'oubli']);
$routeur->get('/reinitialiser', [AuthController::class, 'formulaireReinitialisation']);
$routeur->post('/reinitialiser', [AuthController::class, 'reinitialisation']);

// salons (attente des joueurs + chat)
$routeur->get('/parties', [SalonController::class, 'liste']);
$routeur->post('/salons/creer', [SalonController::class, 'creer']);
$routeur->get('/salon', [SalonController::class, 'voir']);
$routeur->post('/salon/rejoindre', [SalonController::class, 'rejoindre']);
$routeur->post('/salon/quitter', [SalonController::class, 'quitter']);
$routeur->post('/salon/lancer', [SalonController::class, 'lancer']);
$routeur->get('/salon/etat', [SalonController::class, 'etat']);
$routeur->post('/salon/message', [SalonController::class, 'message']);

// partie
$routeur->get('/partie', [PartieController::class, 'jouer']);
$routeur->post('/partie/mot', [PartieController::class, 'mot']);
$routeur->get('/partie/etat', [PartieController::class, 'etat']);
$routeur->get('/partie/resultat', [PartieController::class, 'resultat']);
$routeur->get('/historique', [PartieController::class, 'historique']);

// profil et RGPD
$routeur->get('/profil', [ProfilController::class, 'voir']);
$routeur->post('/profil', [ProfilController::class, 'modifier']);
$routeur->post('/profil/export', [ProfilController::class, 'exporter']);
$routeur->post('/profil/supprimer', [ProfilController::class, 'supprimer']);
$routeur->get('/joueur', [ProfilController::class, 'joueur']);

$routeur->get('/confidentialite', [PageController::class, 'confidentialite']);

$routeur->lancer($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
