<?php $r = $partie['resultat']; $g = $partie['grille']; ?>
<div class="titre-page">
    <h1>Résultats : <?= e($r['salon']) ?></h1>
    <a href="/salon?id=<?= (int) $salonId ?>" class="bouton">Retour au salon</a>
</div>

<p class="gagnant">
    <?php if (count($r['joueurs']) > 1): ?>
        Victoire de <strong><?= e($r['gagnant']['pseudo']) ?></strong> avec <?= $r['gagnant']['score'] ?> points !
    <?php else: ?>
        Score final : <strong><?= $r['gagnant']['score'] ?> points</strong>.
    <?php endif; ?>
</p>

<div class="deux-colonnes">
    <section>
        <div class="grille grille-<?= (int) $g['colonnes'] ?>" aria-label="Grille de la partie">
            <?php foreach ($g['cases'] as $lettre): ?>
                <span class="de"><?= e($lettre === 'QU' ? 'Qu' : $lettre) ?></span>
            <?php endforeach; ?>
        </div>
    </section>

    <section>
        <table class="tableau">
            <thead><tr><th>Rang</th><th>Joueur</th><th>Score</th><th>Mots</th></tr></thead>
            <tbody>
            <?php foreach ($r['joueurs'] as $j): ?>
                <tr>
                    <td><?= $j['rang'] ?></td>
                    <td><?= e($j['pseudo']) ?></td>
                    <td><?= $j['score'] ?> pts</td>
                    <td>
                        <?php foreach ($j['mots'] as $m): ?>
                            <span class="<?= $m['valide'] ? 'mot-ok' : 'mot-ko' ?>"><?= e($m['mot']) ?></span>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="aide">Barré : mot refusé (absent du dictionnaire ou impossible dans la grille).</p>
    </section>
</div>

<section>
    <h2>Mots que personne n'a trouvés (<?= count($r['mots_rates']) ?> sur <?= count($g['solutions']) ?>)</h2>
    <p class="mots-rates">
        <?php foreach ($r['mots_rates'] as $mot): ?>
            <span><?= e($mot) ?></span>
        <?php endforeach; ?>
    </p>
</section>
