<?php
/** @var string $heading */
/** @var string $description */
?>
<section class="info-main shell">
  <div class="status-card">
    <span class="rl-feature-tag"><?= e(tr('Développement dynamique · Prochain lot', 'Dynamic build · Next phase')) ?></span>
    <h1><?= e($heading) ?></h1>
    <p><?= e($description) ?></p>
    <div class="actions center" style="margin-top:26px">
      <a class="primary" href="<?= e(routeUrl('carte')) ?>"><?= e(tr('Voir la carte en direct', 'Open live map')) ?></a>
      <a class="secondary" href="<?= e(routeUrl('accueil')) ?>"><?= e(tr('Retour à l’accueil', 'Back to home')) ?></a>
    </div>
  </div>
</section>
