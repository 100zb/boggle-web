<?php use App\Csrf; ?>
<div class="titre-page">
    <h1><?= e($salon['nom']) ?></h1>
    <a href="/parties" class="bouton bouton-secondaire">Retour aux salons</a>
</div>

<p class="aide">
    Grille <?= $salon['nb_lignes'] ?>x<?= $salon['nb_colonnes'] ?> · <?= intdiv($salon['duree'], 60) ?> min ·
    <?= $salon['nb_max_joueurs'] ?> joueurs max · créé par <?= e($salon['createur']) ?>
</p>

<div class="deux-colonnes">
    <section class="carte">
        <h2>Joueurs</h2>
        <ul id="membres" class="membres">
            <?php foreach ($membres as $m): ?>
                <li><?= e($m['pseudo']) ?></li>
            <?php endforeach; ?>
        </ul>

        <?php if ($membre): ?>
            <?php if ($partie !== null): ?>
                <p class="aide">Une partie est en cours sans toi : tu joueras la prochaine.</p>
            <?php elseif ($peutLancer): ?>
                <form method="post" action="/salon/lancer">
                    <?= Csrf::champ() ?>
                    <input type="hidden" name="salon" value="<?= $salon['id'] ?>">
                    <button type="submit" class="bouton">Lancer la partie</button>
                </form>
            <?php else: ?>
                <p class="aide">En attente du lancement par <?= e($salon['createur']) ?>… La partie s'ouvrira toute seule.</p>
            <?php endif; ?>
            <form method="post" action="/salon/quitter">
                <?= Csrf::champ() ?>
                <input type="hidden" name="salon" value="<?= $salon['id'] ?>">
                <button type="submit" class="bouton bouton-discret-sombre">Quitter le salon</button>
            </form>
        <?php elseif ($salon['statut'] === 'attente'): ?>
            <form method="post" action="/salon/rejoindre">
                <?= Csrf::champ() ?>
                <input type="hidden" name="salon" value="<?= $salon['id'] ?>">
                <button type="submit" class="bouton">Rejoindre ce salon</button>
            </form>
        <?php endif; ?>

        <?php if ($derniere !== null): ?>
            <p class="liens"><a href="/partie/resultat?id=<?= $derniere ?>">Résultats de la dernière partie</a></p>
        <?php endif; ?>
    </section>

    <?php if ($membre): ?>
        <?php require __DIR__ . '/chat.php'; ?>
    <?php endif; ?>
</div>

<?php if ($membre): ?>
    <script src="/js/chat.js" defer></script>
    <script src="/js/salon.js" defer></script>
<?php endif; ?>
