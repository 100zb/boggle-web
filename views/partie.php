<?php use App\Csrf; $salon = ['id' => $partie['salon_id']]; $g = $partie['grille']; ?>
<div class="titre-page">
    <h1><?= e($partie['salon']) ?></h1>
    <p class="chrono" id="chrono" aria-live="off"><?= sprintf('%d:%02d', intdiv($partie['restant'], 60), $partie['restant'] % 60) ?></p>
</div>

<div class="jeu" id="jeu" data-partie="<?= $partie['id'] ?>" data-restant="<?= $partie['restant'] ?>"
     data-colonnes="<?= (int) $g['colonnes'] ?>" data-csrf="<?= e(Csrf::jeton()) ?>">
    <section>
        <div class="grille grille-<?= (int) $g['colonnes'] ?>" id="grille">
            <?php foreach ($g['cases'] as $i => $lettre): ?>
                <button type="button" class="de" data-i="<?= $i ?>"><?= e($lettre === 'QU' ? 'Qu' : $lettre) ?></button>
            <?php endforeach; ?>
        </div>
        <form id="form-mot" class="ligne-saisie">
            <label for="mot" class="invisible">Mot</label>
            <input type="text" id="mot" name="mot" maxlength="30" autocomplete="off" autocapitalize="characters"
                   spellcheck="false" placeholder="Tape un mot ou clique sur les dés" required>
            <button type="submit" class="bouton">Valider</button>
        </form>
        <p id="retour" class="retour" role="status"></p>
        <p class="aide">Lettres voisines (même en diagonale), chaque dé une seule fois par mot, 3 lettres minimum.
            Points : 3-4 lettres = 1, 5 = 2, 6 = 3, 7 = 5, 8 et plus = 11.</p>
    </section>

    <section class="carte">
        <h2>Mes mots <span id="mon-score"></span></h2>
        <ul id="mes-mots" class="mots">
            <?php foreach (array_reverse($mots) as $m): ?>
                <li class="<?= $m['valide'] ? 'mot-ok' : 'mot-ko' ?>"><?= e($m['mot']) ?><?= $m['valide'] ? ' +' . $m['points'] : '' ?></li>
            <?php endforeach; ?>
        </ul>
        <h2>Scores</h2>
        <ol id="scores" class="scores">
            <?php foreach ($scores as $s): ?>
                <li><?= e($s['pseudo']) ?> : <?= $s['score'] ?> pts (<?= $s['nb_mots'] ?> mots)</li>
            <?php endforeach; ?>
        </ol>
    </section>
</div>

<?php require __DIR__ . '/chat.php'; ?>

<script src="/js/chat.js" defer></script>
<script src="/js/partie.js" defer></script>
