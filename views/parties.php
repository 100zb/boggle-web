<?php use App\Csrf; use App\Session; ?>
<div class="titre-page">
    <h1>Salut <?= e(Session::pseudo()) ?> !</h1>
</div>

<div class="deux-colonnes">
    <section>
        <h2>Salons</h2>
        <?php if (!$salons): ?>
            <p class="aide">Aucun salon ouvert pour l'instant. Crée le premier !</p>
        <?php else: ?>
            <table class="tableau">
                <thead>
                <tr><th>Salon</th><th>Grille</th><th>Durée</th><th>Joueurs</th><th>Statut</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($salons as $salon): ?>
                    <tr>
                        <td><?= e($salon['nom']) ?></td>
                        <td><?= $salon['nb_lignes'] ?>x<?= $salon['nb_colonnes'] ?></td>
                        <td><?= intdiv($salon['duree'], 60) ?> min</td>
                        <td><?= $salon['nb_joueurs'] ?> / <?= $salon['nb_max_joueurs'] ?></td>
                        <td><span class="statut"><?= $salon['statut'] === 'attente' ? 'En attente' : 'En cours' ?></span></td>
                        <td>
                            <?php if ($salon['membre']): ?>
                                <a class="bouton bouton-petit" href="/salon?id=<?= $salon['id'] ?>">Entrer</a>
                            <?php elseif ($salon['statut'] === 'attente' && $salon['nb_joueurs'] < $salon['nb_max_joueurs']): ?>
                                <form method="post" action="/salon/rejoindre">
                                    <?= Csrf::champ() ?>
                                    <input type="hidden" name="salon" value="<?= $salon['id'] ?>">
                                    <button type="submit" class="bouton bouton-petit">Rejoindre</button>
                                </form>
                            <?php else: ?>
                                <button type="button" class="bouton bouton-petit" disabled>Complet</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="carte">
        <h2>Créer un salon</h2>
        <form method="post" action="/salons/creer">
            <?= Csrf::champ() ?>
            <label for="nom">Nom du salon</label>
            <input type="text" id="nom" name="nom" required maxlength="50" value="Salon de <?= e(Session::pseudo()) ?>">

            <label for="taille">Grille</label>
            <select id="taille" name="taille">
                <?php foreach ($tailles as $t): ?>
                    <option value="<?= $t ?>"<?= $t === 4 ? ' selected' : '' ?>><?= $t ?> x <?= $t ?></option>
                <?php endforeach; ?>
            </select>

            <label for="duree">Durée</label>
            <select id="duree" name="duree">
                <?php foreach ($durees as $d): ?>
                    <option value="<?= $d ?>"<?= $d === 180 ? ' selected' : '' ?>><?= intdiv($d, 60) ?> min</option>
                <?php endforeach; ?>
            </select>

            <label for="max">Joueurs maximum</label>
            <select id="max" name="max">
                <?php for ($n = 1; $n <= 10; $n++): ?>
                    <option value="<?= $n ?>"<?= $n === 4 ? ' selected' : '' ?>><?= $n ?><?= $n === 1 ? ' (entraînement solo)' : '' ?></option>
                <?php endfor; ?>
            </select>

            <button type="submit" class="bouton">Créer le salon</button>
        </form>
    </section>
</div>

<section>
    <h2>Mes dernières parties</h2>
    <?php if (!$historique): ?>
        <p class="aide">Tu n'as pas encore terminé de partie.</p>
    <?php else: ?>
        <table class="tableau">
            <thead>
            <tr><th>Date</th><th>Salon</th><th>Score</th><th>Classement</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($historique as $ligne): ?>
                <tr>
                    <td><?= e($ligne['date']) ?></td>
                    <td><?= e($ligne['salon']) ?></td>
                    <td><?= $ligne['score'] ?> pts</td>
                    <td><?= $ligne['rang'] ?><?= $ligne['rang'] === 1 ? 'er' : 'e' ?> / <?= $ligne['nb_joueurs'] ?></td>
                    <td><a href="/partie/resultat?id=<?= $ligne['partie'] ?>">Détails</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="liens"><a href="/historique">Tout l'historique et le classement</a></p>
    <?php endif; ?>
</section>
