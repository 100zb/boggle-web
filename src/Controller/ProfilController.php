<?php

namespace App\Controller;

use App\Model\JoueurModel;
use App\Model\PartieModel;
use App\Session;

// profil du joueur et droits RGPD (acces / export, effacement)
class ProfilController extends Controller
{
    public function voir(): void
    {
        $this->exigerConnexion();
        $this->vue('profil', [
            'profil' => (new JoueurModel())->profilPrive(Session::joueurId()),
            'stats' => (new PartieModel())->stats(Session::joueurId()),
        ], 'Boggle - Mon profil');
    }

    public function modifier(): void
    {
        $this->exigerConnexion();
        $nom = trim($this->champ('nom'));
        $prenom = trim($this->champ('prenom'));
        $bio = trim($this->champ('bio'));
        if (mb_strlen($nom) > 50 || mb_strlen($prenom) > 50 || mb_strlen($bio) > 300) {
            Session::flash('Nom et prénom : 50 caractères max, bio : 300 caractères max.', 'erreur');
            $this->rediriger('/profil');
        }
        (new JoueurModel())->modifierProfil(Session::joueurId(), $nom, $prenom, $bio, $this->champ('public') === 'oui');
        Session::flash('Profil enregistré.');
        $this->rediriger('/profil');
    }

    // droit d'acces (article 15) : fichier JSON avec toutes ses donnees
    // en POST avec CSRF : un autre site ne peut pas declencher le telechargement
    public function exporter(): void
    {
        $this->exigerConnexion();
        $json = (new JoueurModel())->exporter(Session::joueurId());
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="boggle-mes-donnees.json"');
        header('Cache-Control: no-store');
        echo json_encode(json_decode($json), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    // droit a l'effacement (article 17) : on redemande le mot de passe avant
    public function supprimer(): void
    {
        $this->exigerConnexion();
        $joueurs = new JoueurModel();
        $infos = $joueurs->infosConnexion(Session::pseudo());
        if ($infos === null || !password_verify($this->champ('mdp'), $infos['mdp_hash'])) {
            Session::flash('Mot de passe incorrect, ton compte n\'a pas été supprimé.', 'erreur');
            $this->rediriger('/profil');
        }
        $joueurs->supprimer(Session::joueurId());
        Session::detruire();
        session_start();
        Session::flash('Ton compte a été supprimé. Tes parties restent dans l\'historique des autres joueurs, sous un pseudo anonyme.');
        $this->rediriger('/');
    }

    // profil d'un autre joueur : seulement s'il l'a rendu public (vue profil_public)
    public function joueur(): void
    {
        $this->exigerConnexion();
        $pseudo = $_GET['pseudo'] ?? '';
        $profil = is_string($pseudo) ? (new JoueurModel())->profilPublic($pseudo) : null;
        if ($profil === null) {
            $this->pageIntrouvable('Ce joueur n\'existe pas ou son profil est privé.');
        }
        $this->vue('joueur', ['profil' => $profil, 'stats' => (new PartieModel())->stats($profil['id'])], 'Boggle - ' . $profil['pseudo']);
    }
}
