<?php

namespace App\Controller;

use App\Model\PartieModel;
use App\Session;

// une partie : grille, chrono, saisie des mots, puis resultats ; historique et classement
class PartieController extends Controller
{
    public function jouer(): void
    {
        $this->exigerConnexion();
        $parties = new PartieModel();
        $parties->terminerExpirees();
        $partie = $parties->infos($this->idUrl());
        $joueur = Session::joueurId();

        if ($partie === null || !$parties->estJoueur($partie['id'], $joueur)) {
            $this->pageIntrouvable('Cette partie n\'existe pas ou tu n\'y participes pas.');
        }
        if ($partie['statut'] === 'terminee') {
            $this->rediriger('/partie/resultat?id=' . $partie['id']);
        }

        $this->vue('partie', [
            'partie' => $partie,
            'mots' => $parties->mesMots($joueur, $partie['id']),
            'scores' => $parties->scores($partie['id']),
        ], 'Boggle - Partie');
    }

    // appele par fetch() a chaque mot : la BDD decide si le mot est valide
    public function mot(): void
    {
        $joueur = $this->exigerConnexionJson();
        $parties = new PartieModel();
        $id = (int) $this->champ('partie');
        if (!$parties->estJoueur($id, $joueur)) {
            $this->json(['erreur' => 'Tu ne participes pas à cette partie.'], 403);
        }

        $mot = self::normaliser($this->champ('mot'));
        if (!preg_match('/^[A-Z]{3,30}$/', $mot)) {
            $this->json(['erreur' => 'Un mot fait au moins 3 lettres (et seulement des lettres).'], 400);
        }

        $resultat = $parties->proposer($joueur, $id, $mot);
        if (isset($resultat['erreur'])) {
            $this->json($resultat, 409);
        }
        $this->json($resultat);
    }

    // appele toutes les 2 s pendant la partie : temps restant et scores
    public function etat(): void
    {
        $joueur = $this->exigerConnexionJson();
        $parties = new PartieModel();
        $id = $this->idUrl();
        if (!$parties->estJoueur($id, $joueur)) {
            $this->json(['erreur' => 'Tu ne participes pas à cette partie.'], 403);
        }
        $parties->terminerExpirees();
        $partie = $parties->infos($id);
        $this->json([
            'statut' => $partie['statut'],
            'restant' => $partie['restant'],
            'scores' => $parties->scores($id),
        ]);
    }

    public function resultat(): void
    {
        $this->exigerConnexion();
        $parties = new PartieModel();
        $parties->terminerExpirees();
        $id = $this->idUrl();
        $partie = $parties->resultat($id);
        if ($partie === null) {
            $infos = $parties->infos($id);
            if ($infos !== null && $parties->estJoueur($id, Session::joueurId())) {
                $this->rediriger('/partie?id=' . $id); // pas encore finie
            }
            $this->pageIntrouvable('Cette partie n\'existe pas ou n\'est pas terminée.');
        }
        $infos = $parties->infos($id);
        $this->vue('resultat', ['partie' => $partie, 'id' => $id, 'salonId' => $infos['salon_id']], 'Boggle - Résultats');
    }

    public function historique(): void
    {
        $this->exigerConnexion();
        $parties = new PartieModel();
        $parties->terminerExpirees();
        $joueur = Session::joueurId();
        $this->vue('historique', [
            'historique' => $parties->historique($joueur),
            'stats' => $parties->stats($joueur),
            'classement' => $parties->classement(),
        ], 'Boggle - Historique');
    }

    // la grille est en majuscules sans accents : "Été" devient "ETE"
    public static function normaliser(string $mot): string
    {
        $mot = mb_strtoupper(trim($mot), 'UTF-8');
        return strtr($mot, [
            'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Ç' => 'C', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'Î' => 'I', 'Ï' => 'I', 'Ô' => 'O', 'Ö' => 'O', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ÿ' => 'Y',
            'Œ' => 'OE', 'Æ' => 'AE',
        ]);
    }
}
