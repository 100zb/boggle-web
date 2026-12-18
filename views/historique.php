<div class="titre-page"><h1>Historique</h1></div>

<section class="stats">
    <div><strong><?= $stats['nb_parties'] ?></strong> parties</div>
    <div><strong><?= $stats['victoires'] ?></strong> victoires</div>
    <div><strong><?= $stats['meilleur_score'] ?></strong> meilleur score</div>
    <div><strong><?= e((string) $stats['score_moyen']) ?></strong> score moyen</div>
    <div><strong><?= $stats['nb_mots_valides'] ?></strong> mots trouvés</div>
</section>

<section>
    <h2>Mes parties</h2>
    <?php if (!$historique): ?>
        <p class="aide">Aucune partie terminée pour l'instant.</p>
    <?php else: ?>
        <table class="tableau">
            <thead><tr><th>Date</th><th>Salon</th><th>Score</th><th>Classement</th><th>Mots</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($historique as $h): ?>
                <tr>
                    <td><?= e($h['date']) ?></td>
                    <td><?= e($h['salon']) ?></td>
                    <td><?= $h['score'] ?> pts</td>
                    <td><?= $h['gagne'] && $h['nb_joueurs'] > 1 ? 'Victoire' : $h['rang'] . ' / ' . $h['nb_joueurs'] ?></td>
                    <td><?= $h['nb_mots'] ?></td>
                    <td><a href="/partie/resultat?id=<?= $h['partie'] ?>">Détails</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section>
    <h2>Classement général</h2>
    <table class="tableau">
        <thead><tr><th>#</th><th>Joueur</th><th>Total</th><th>Parties</th><th>Meilleur score</th></tr></thead>
        <tbody>
        <?php foreach ($classement as $i => $c): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><a href="/joueur?pseudo=<?= e(urlencode($c['pseudo'])) ?>"><?= e($c['pseudo']) ?></a></td>
                <td><?= $c['total'] ?></td>
                <td><?= $c['nb_parties'] ?></td>
                <td><?= $c['meilleur'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="aide">Le profil d'un joueur ne s'ouvre que s'il l'a rendu public.</p>
</section>
