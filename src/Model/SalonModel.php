<?php

namespace App\Model;

use App\Database;
use PDO;
use PDOException;

// salons, membres et chat
// les regles (salon plein, salon deja lance) sont verifiees par le trigger verif_salon en BDD
class SalonModel
{
    private PDO $bdd;

    public function __construct()
    {
        $this->bdd = Database::get();
    }

    // salons qui ont au moins un joueur ; $joueur sert a savoir si on en fait partie
    public function ouverts(int $joueur): array
    {
        $req = $this->bdd->prepare(
            "SELECT s.id, s.nom, s.nb_lignes, s.nb_colonnes, s.duree, s.nb_max_joueurs, s.statut,
                    COUNT(m.joueur_id) AS nb_joueurs,
                    BOOL_OR(m.joueur_id = ?) AS membre
             FROM salon s JOIN membre_salon m ON m.salon_id = s.id
             WHERE s.statut <> 'ferme'
             GROUP BY s.id
             ORDER BY BOOL_OR(m.joueur_id = ?) DESC, s.statut, s.date_creation DESC
             LIMIT 50");
        $req->execute([$joueur, $joueur]);
        return $req->fetchAll();
    }

    // le createur entre directement dans son salon (transaction : tout ou rien)
    public function creer(string $nom, int $createur, int $lignes, int $colonnes, int $duree, int $max): int
    {
        $this->bdd->beginTransaction();
        try {
            $req = $this->bdd->prepare(
                'INSERT INTO salon (nom, createur_id, nb_lignes, nb_colonnes, duree, nb_max_joueurs)
                 VALUES (?, ?, ?, ?, ?, ?) RETURNING id');
            $req->execute([$nom, $createur, $lignes, $colonnes, $duree, $max]);
            $id = (int) $req->fetchColumn();
            $this->bdd->prepare('INSERT INTO membre_salon (salon_id, joueur_id) VALUES (?, ?)')->execute([$id, $createur]);
            $this->bdd->commit();
            return $id;
        } catch (PDOException $e) {
            $this->bdd->rollBack();
            throw $e;
        }
    }

    public function trouver(int $id): ?array
    {
        $req = $this->bdd->prepare(
            'SELECT s.*, j.pseudo AS createur FROM salon s JOIN joueur j ON j.id = s.createur_id WHERE s.id = ?');
        $req->execute([$id]);
        return $req->fetch() ?: null;
    }

    public function membres(int $salon): array
    {
        $req = $this->bdd->prepare(
            'SELECT j.id, j.pseudo FROM membre_salon m JOIN joueur j ON j.id = m.joueur_id
             WHERE m.salon_id = ? ORDER BY m.date_arrivee');
        $req->execute([$salon]);
        return $req->fetchAll();
    }

    public function estMembre(int $salon, int $joueur): bool
    {
        $req = $this->bdd->prepare('SELECT 1 FROM membre_salon WHERE salon_id = ? AND joueur_id = ?');
        $req->execute([$salon, $joueur]);
        return (bool) $req->fetchColumn();
    }

    // null si tout va bien, sinon le message du trigger (salon plein, deja lance...)
    public function rejoindre(int $salon, int $joueur): ?string
    {
        try {
            $this->bdd->prepare('INSERT INTO membre_salon (salon_id, joueur_id) VALUES (?, ?)')->execute([$salon, $joueur]);
            return null;
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                return null; // deja dedans
            }
            if ($e->getCode() === 'P0001') {
                return Erreur::message($e);
            }
            throw $e;
        }
    }

    public function quitter(int $salon, int $joueur): void
    {
        $this->bdd->prepare('DELETE FROM membre_salon WHERE salon_id = ? AND joueur_id = ?')->execute([$salon, $joueur]);
    }

    public function partieEnCours(int $salon): ?int
    {
        $req = $this->bdd->prepare("SELECT id FROM partie WHERE salon_id = ? AND statut = 'en_cours' ORDER BY id DESC LIMIT 1");
        $req->execute([$salon]);
        $id = $req->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function dernierePartie(int $salon): ?int
    {
        $req = $this->bdd->prepare("SELECT id FROM partie WHERE salon_id = ? AND statut = 'terminee' ORDER BY id DESC LIMIT 1");
        $req->execute([$salon]);
        $id = $req->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    // messages apres l'id $apres (le navigateur ne redemande que les nouveaux)
    public function messages(int $salon, int $apres): array
    {
        $req = $this->bdd->prepare(
            "SELECT * FROM (
                 SELECT m.id, j.pseudo, m.contenu, TO_CHAR(m.date_envoi, 'HH24:MI') AS heure
                 FROM message m JOIN joueur j ON j.id = m.joueur_id
                 WHERE m.salon_id = ? AND m.id > ?
                 ORDER BY m.id DESC LIMIT 50
             ) t ORDER BY id");
        $req->execute([$salon, $apres]);
        return $req->fetchAll();
    }

    public function envoyerMessage(int $salon, int $joueur, string $contenu): void
    {
        $this->bdd->prepare('INSERT INTO message (salon_id, joueur_id, contenu) VALUES (?, ?, ?)')
            ->execute([$salon, $joueur, $contenu]);
    }
}
