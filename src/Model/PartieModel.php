<?php

namespace App\Model;

use App\Database;
use PDO;
use PDOException;

// deroulement d'une partie, resultats et historique
// le calcul (validite d'un mot, points, score, fin de partie) est fait par la BDD :
// le PHP n'envoie que joueur, partie et mot (anti-triche)
class PartieModel
{
    private PDO $bdd;

    public function __construct()
    {
        $this->bdd = Database::get();
    }

    // appelee a chaque page de jeu : termine les parties dont le chrono est fini
    // meme si tous les joueurs ont ferme l'onglet
    public function terminerExpirees(): void
    {
        $this->bdd->query('SELECT terminer_parties_expirees()');
    }

    // id de la nouvelle partie, ou le message de la BDD (salon deja lance, salon vide...)
    public function lancer(int $salon, array $cases, array $solutions): int|string
    {
        try {
            $req = $this->bdd->prepare('SELECT lancer_partie(?, ?, ?)');
            $req->execute([$salon, implode(' ', $cases), implode(' ', $solutions)]);
            return (int) $req->fetchColumn();
        } catch (PDOException $e) {
            if ($e->getCode() === 'P0001') {
                return Erreur::message($e);
            }
            throw $e;
        }
    }

    // le temps restant est calcule par PostgreSQL : une seule horloge pour tout le monde
    public function infos(int $partie): ?array
    {
        $req = $this->bdd->prepare(
            "SELECT p.id, p.salon_id, p.statut, p.grille, s.nom AS salon, s.duree,
                    GREATEST(0, CEIL(EXTRACT(EPOCH FROM (p.date_debut + s.duree * INTERVAL '1 second' - NOW()))))::int AS restant
             FROM partie p JOIN salon s ON s.id = p.salon_id
             WHERE p.id = ?");
        $req->execute([$partie]);
        $infos = $req->fetch();
        if (!$infos) {
            return null;
        }
        $infos['grille'] = json_decode($infos['grille'], true);
        return $infos;
    }

    public function estJoueur(int $partie, int $joueur): bool
    {
        $req = $this->bdd->prepare('SELECT 1 FROM participation WHERE partie_id = ? AND joueur_id = ?');
        $req->execute([$partie, $joueur]);
        return (bool) $req->fetchColumn();
    }

    // renvoie ['valide' => bool, 'points' => int] ou ['erreur' => message]
    // le trigger avant_mot remplit valide et points, RETURNING nous les redonne
    public function proposer(int $joueur, int $partie, string $mot): array
    {
        try {
            $req = $this->bdd->prepare(
                'INSERT INTO mot_propose (joueur_id, partie_id, mot) VALUES (?, ?, ?) RETURNING mot, valide, points');
            $req->execute([$joueur, $partie, $mot]);
            return $req->fetch();
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                return ['erreur' => 'Tu as déjà proposé ce mot.'];
            }
            if ($e->getCode() === 'P0001') {
                return ['erreur' => 'La partie est terminée.', 'fin' => true];
            }
            throw $e;
        }
    }

    public function mesMots(int $joueur, int $partie): array
    {
        $req = $this->bdd->prepare(
            'SELECT mot, valide, points FROM mot_propose WHERE joueur_id = ? AND partie_id = ? ORDER BY id');
        $req->execute([$joueur, $partie]);
        return $req->fetchAll();
    }

    // scores en direct (on ne montre pas les mots des autres pendant la partie)
    public function scores(int $partie): array
    {
        $req = $this->bdd->prepare(
            'SELECT j.pseudo, pa.score,
                    (SELECT COUNT(*) FROM mot_propose m WHERE m.partie_id = pa.partie_id AND m.joueur_id = pa.joueur_id AND m.valide) AS nb_mots
             FROM participation pa JOIN joueur j ON j.id = pa.joueur_id
             WHERE pa.partie_id = ? ORDER BY pa.score DESC, j.pseudo');
        $req->execute([$partie]);
        return $req->fetchAll();
    }

    // l'archive JSONB remplie par terminer_partie()
    public function resultat(int $partie): ?array
    {
        $req = $this->bdd->prepare("SELECT grille, resultat FROM partie WHERE id = ? AND statut = 'terminee'");
        $req->execute([$partie]);
        $ligne = $req->fetch();
        if (!$ligne) {
            return null;
        }
        return ['grille' => json_decode($ligne['grille'], true), 'resultat' => json_decode($ligne['resultat'], true)];
    }

    public function historique(int $joueur): array
    {
        $req = $this->bdd->prepare(
            "SELECT h.*, TO_CHAR(h.date_debut, 'DD/MM/YYYY HH24:MI') AS date, p.resultat->>'salon' AS salon
             FROM historique_joueur(?) h JOIN partie p ON p.id = h.partie
             LIMIT 50");
        $req->execute([$joueur]);
        return $req->fetchAll();
    }

    public function stats(int $joueur): array
    {
        $req = $this->bdd->prepare('SELECT * FROM stats_joueur(?)');
        $req->execute([$joueur]);
        return $req->fetch();
    }

    public function classement(): array
    {
        return $this->bdd->query('SELECT * FROM classement LIMIT 20')->fetchAll();
    }
}
