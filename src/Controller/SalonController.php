<?php

namespace App\Controller;

use App\Model\PartieModel;
use App\Model\SalonModel;
use App\Moteur;
use App\Session;

// salons : liste, creation, attente des joueurs, chat, lancement de la partie
class SalonController extends Controller
{
    private const TAILLES = [4, 5, 6];
    private const DUREES = [60, 120, 180, 300];
    private const MESSAGE_MAX = 500;
    // une grille avec trop peu de mots n'est pas amusante : on retire (au plus 5 fois)
    private const MOTS_MIN = 15;

    // page d'accueil d'un joueur connecte
    public function liste(): void
    {
        $this->exigerConnexion();
        (new PartieModel())->terminerExpirees();
        $joueur = Session::joueurId();
        $this->vue('parties', [
            'salons' => (new SalonModel())->ouverts($joueur),
            'historique' => array_slice((new PartieModel())->historique($joueur), 0, 5),
            'tailles' => self::TAILLES,
            'durees' => self::DUREES,
        ], 'Boggle - Salons');
    }

    public function creer(): void
    {
        $this->exigerConnexion();
        $nom = trim($this->champ('nom'));
        $taille = (int) $this->champ('taille');
        $duree = (int) $this->champ('duree');
        $max = (int) $this->champ('max');

        // listes fermees : on ne garde que les valeurs proposees dans le formulaire
        if (mb_strlen($nom) < 1 || mb_strlen($nom) > 50 || !in_array($taille, self::TAILLES, true)
            || !in_array($duree, self::DUREES, true) || $max < 1 || $max > 10) {
            Session::flash('Salon invalide : nom de 1 à 50 caractères, taille, durée et nombre de joueurs proposés.', 'erreur');
            $this->rediriger('/parties');
        }

        $id = (new SalonModel())->creer($nom, Session::joueurId(), $taille, $taille, $duree, $max);
        $this->rediriger('/salon?id=' . $id);
    }

    public function voir(): void
    {
        $this->exigerConnexion();
        (new PartieModel())->terminerExpirees();
        $salons = new SalonModel();
        $salon = $salons->trouver($this->idUrl());
        if ($salon === null) {
            $this->pageIntrouvable('Ce salon n\'existe pas.');
        }

        $joueur = Session::joueurId();
        $membre = $salons->estMembre($salon['id'], $joueur);
        $partie = $salons->partieEnCours($salon['id']);
        if ($partie !== null && (new PartieModel())->estJoueur($partie, $joueur)) {
            $this->rediriger('/partie?id=' . $partie);
        }

        $membres = $salons->membres($salon['id']);
        $this->vue('salon', [
            'salon' => $salon,
            'membres' => $membres,
            'membre' => $membre,
            'peutLancer' => $membre && $this->peutLancer($salon, $membres, $joueur),
            'partie' => $partie,
            'derniere' => $salons->dernierePartie($salon['id']),
        ], 'Boggle - ' . $salon['nom']);
    }

    public function rejoindre(): void
    {
        $this->exigerConnexion();
        $id = (int) $this->champ('salon');
        $erreur = (new SalonModel())->rejoindre($id, Session::joueurId());
        if ($erreur !== null) {
            Session::flash($erreur, 'erreur');
            $this->rediriger('/parties');
        }
        $this->rediriger('/salon?id=' . $id);
    }

    public function quitter(): void
    {
        $this->exigerConnexion();
        (new SalonModel())->quitter((int) $this->champ('salon'), Session::joueurId());
        Session::flash('Tu as quitté le salon.');
        $this->rediriger('/parties');
    }

    // le moteur C tire la grille et la resout, puis la BDD cree la partie
    public function lancer(): void
    {
        $this->exigerConnexion();
        $salons = new SalonModel();
        $salon = $salons->trouver((int) $this->champ('salon'));
        $joueur = Session::joueurId();
        if ($salon === null || !$salons->estMembre($salon['id'], $joueur)
            || !$this->peutLancer($salon, $salons->membres($salon['id']), $joueur)) {
            Session::flash('Seul le créateur du salon peut lancer la partie.', 'erreur');
            $this->rediriger('/parties');
        }

        $moteur = new Moteur();
        $l = (int) $salon['nb_lignes'];
        $c = (int) $salon['nb_colonnes'];
        for ($essai = 0; $essai < 5; $essai++) {
            $cases = $moteur->tirerGrille($l, $c);
            $solutions = $moteur->solutions($l, $c, $cases);
            if (count($solutions) >= self::MOTS_MIN) {
                break;
            }
        }

        $resultat = (new PartieModel())->lancer($salon['id'], $cases, $solutions);
        if (is_string($resultat)) {
            Session::flash($resultat, 'erreur');
            $this->rediriger('/salon?id=' . $salon['id']);
        }
        $this->rediriger('/partie?id=' . $resultat);
    }

    // appele toutes les 2 s par le JavaScript : joueurs, nouveaux messages, partie lancee ?
    public function etat(): void
    {
        $joueur = $this->exigerConnexionJson();
        $salons = new SalonModel();
        $id = $this->idUrl();
        if (!$salons->estMembre($id, $joueur)) {
            $this->json(['erreur' => 'Tu ne fais pas partie de ce salon.'], 403);
        }
        (new PartieModel())->terminerExpirees();
        $partie = $salons->partieEnCours($id);
        $this->json([
            'membres' => array_column($salons->membres($id), 'pseudo'),
            'messages' => $salons->messages($id, $this->idUrl('apres')),
            'partie' => $partie !== null && (new PartieModel())->estJoueur($partie, $joueur) ? $partie : null,
        ]);
    }

    public function message(): void
    {
        $joueur = $this->exigerConnexionJson();
        $salons = new SalonModel();
        $id = (int) $this->champ('salon');
        $contenu = trim($this->champ('contenu'));
        if (!$salons->estMembre($id, $joueur)) {
            $this->json(['erreur' => 'Tu ne fais pas partie de ce salon.'], 403);
        }
        if ($contenu === '' || mb_strlen($contenu) > self::MESSAGE_MAX) {
            $this->json(['erreur' => 'Message vide ou trop long (500 caractères max).'], 400);
        }
        // anti-spam simple : un message par seconde au plus
        if (microtime(true) - ($_SESSION['dernier_message'] ?? 0) < 1) {
            $this->json(['erreur' => 'Doucement, un message par seconde.'], 429);
        }
        $_SESSION['dernier_message'] = microtime(true);
        $salons->envoyerMessage($id, $joueur, $contenu);
        $this->json(['ok' => true]);
    }

    // le createur lance ; s'il est parti, n'importe quel joueur restant peut lancer
    private function peutLancer(array $salon, array $membres, int $joueur): bool
    {
        $ids = array_column($membres, 'id');
        return $salon['createur_id'] === $joueur || !in_array($salon['createur_id'], $ids, true);
    }
}
