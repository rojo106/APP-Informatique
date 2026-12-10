<section class="info-main shell">
  <div class="status-card">
    <span class="rl-feature-tag">404</span>
    <h1><?= e(tr('Page introuvable', 'Page not found')) ?></h1>
    <p><?= e(tr('La page demandée n’existe pas ou a été déplacée.', 'The requested page does not exist or has been moved.')) ?></p>
    <div class="actions center" style="margin-top:24px">
      <a class="primary" href="<?= e(routeUrl('accueil')) ?>"><?= e(tr('Retour à l’accueil', 'Back to home')) ?></a>
    </div>
  </div>
</section>
