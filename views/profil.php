<?php use App\Csrf; ?>
<div class="titre-page"><h1>Mon profil</h1></div>

<div class="deux-colonnes">
    <section class="carte">
        <h2><?= e($profil['pseudo']) ?></h2>
        <p class="aide">Email : <?= $profil['email'] ? e($profil['email']) : 'aucun' ?> (chiffré en base, jamais affiché aux autres).</p>
        <form method="post" action="/profil">
            <?= Csrf::champ() ?>
            <label for="prenom">Prénom <span class="facultatif">(facultatif, chiffré)</span></label>
            <input type="text" id="prenom" name="prenom" maxlength="50" value="<?= e($profil['prenom']) ?>">

            <label for="nom">Nom <span class="facultatif">(facultatif, chiffré)</span></label>
            <input type="text" id="nom" name="nom" maxlength="50" value="<?= e($profil['nom']) ?>">

            <label for="bio">Bio <span class="facultatif">(facultatif, 300 caractères)</span></label>
            <textarea id="bio" name="bio" maxlength="300" rows="3"><?= e($profil['bio']) ?></textarea>

            <div class="case">
                <input type="checkbox" id="public" name="public" value="oui"<?= $profil['est_public'] ? ' checked' : '' ?>>
                <label for="public">Profil public : les autres joueurs voient mon pseudo, ma bio et mon nombre de parties (jamais mon email ni mon nom).</label>
            </div>

            <button type="submit" class="bouton">Enregistrer</button>
        </form>
    </section>

    <section>
        <section class="carte">
            <h2>Mes statistiques</h2>
            <ul>
                <li><?= $stats['nb_parties'] ?> parties, <?= $stats['victoires'] ?> victoires</li>
                <li>Meilleur score : <?= $stats['meilleur_score'] ?> points</li>
                <li>Score moyen : <?= e((string) $stats['score_moyen']) ?></li>
                <li><?= $stats['nb_mots_valides'] ?> mots trouvés</li>
            </ul>
        </section>

        <section class="carte">
            <h2>Mes données</h2>
            <form method="post" action="/profil/export">
                <?= Csrf::champ() ?>
                <p>Télécharge toutes les données que le site garde sur toi (compte, parties, messages).</p>
                <button type="submit" class="bouton bouton-secondaire">Télécharger (JSON)</button>
            </form>

            <form method="post" action="/profil/supprimer" class="zone-danger">
                <?= Csrf::champ() ?>
                <h3>Supprimer mon compte</h3>
                <p>Ton compte est anonymisé : email, nom et mot de passe effacés, messages remplacés. Tes anciennes parties restent chez les autres joueurs sous un pseudo anonyme. C'est définitif.</p>
                <label for="mdp-suppr">Mot de passe pour confirmer</label>
                <input type="password" id="mdp-suppr" name="mdp" required autocomplete="current-password" maxlength="72">
                <button type="submit" class="bouton bouton-danger">Supprimer définitivement</button>
            </form>
        </section>
    </section>
</div>
