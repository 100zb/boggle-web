<div class="titre-page"><h1><?= e($profil['pseudo']) ?></h1></div>
<section class="carte">
    <?php if ($profil['bio']): ?>
        <p><?= nl2br(e($profil['bio'])) ?></p>
    <?php endif; ?>
    <ul>
        <li>Inscrit depuis le <?= e(date('d/m/Y', strtotime($profil['date_inscription']))) ?></li>
        <li><?= $stats['nb_parties'] ?> parties terminées, <?= $stats['victoires'] ?> victoires</li>
        <li>Meilleur score : <?= $stats['meilleur_score'] ?> points</li>
    </ul>
</section>
