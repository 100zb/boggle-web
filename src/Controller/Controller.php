<?php

namespace App\Controller;

use App\Config;
use App\Session;
use App\Vue;

abstract class Controller
{
    protected function vue(string $nom, array $donnees = [], string $titre = 'Boggle'): void
    {
        Vue::afficher($nom, $donnees, $titre);
    }

    protected function rediriger(string $chemin): void
    {
        header('Location: ' . $chemin);
        exit;
    }

    protected function exigerConnexion(): void
    {
        if (Session::joueurId() === null) {
            Session::flash('Connecte-toi pour accéder à cette page.');
            $this->rediriger('/');
        }
    }

    // un champ de formulaire peut arriver sous forme de tableau (pseudo[]=...) : on le refuse
    protected function champ(string $nom): string
    {
        $valeur = $_POST[$nom] ?? '';
        return is_string($valeur) ? $valeur : '';
    }

    // id passe dans l'URL (?id=12) : un entier positif, sinon 0
    protected function idUrl(string $nom = 'id'): int
    {
        $valeur = $_GET[$nom] ?? '';
        return is_string($valeur) && ctype_digit($valeur) && strlen($valeur) < 10 ? (int) $valeur : 0;
    }

    // reponse aux appels fetch() du JavaScript
    protected function json(array $donnees, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // pour les appels fetch() : pas de redirection vers l'accueil, une erreur 401
    protected function exigerConnexionJson(): int
    {
        $id = Session::joueurId();
        if ($id === null) {
            $this->json(['erreur' => 'Session expirée, reconnecte-toi.'], 401);
        }
        return $id;
    }

    protected function pageIntrouvable(string $message = 'Cette page n\'existe pas.'): void
    {
        http_response_code(404);
        $this->vue('erreur', ['message' => $message], 'Page introuvable');
        exit;
    }

    // Render passe par Cloudflare : REMOTE_ADDR vaut ::1 pour tout le monde.
    // CF-Connecting-IP est rempli par Cloudflare (un client ne peut pas l'imposer),
    // alors que X-Forwarded-For peut etre invente par le client
    protected function ip(): string
    {
        $cloudflare = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '';
        if (Config::get('DERRIERE_PROXY') === 'oui' && $cloudflare !== '') {
            return $cloudflare;
        }
        return $_SERVER['REMOTE_ADDR'] ?? '';
    }
}
