<?php
/** @var string $heading */
/** @var string $lead */
/** @var array<int, array<string, mixed>> $sections */
/** @var bool $showLicenceLink */
?>
<section class="info-main shell">
  <h1><?= e($heading) ?></h1>
  <p class="info-lead"><?= e($lead) ?></p>

  <div class="info-layout">
    <aside class="info-toc" aria-label="<?= e(tr('Sommaire', 'Contents')) ?>">
      <h2><?= e(tr('Sommaire', 'Contents')) ?></h2>
      <?php foreach ($sections as $idx => $sec):
        $num = $idx + 1;
        $title = APP_LANG === 'en' ? $sec['titre_en'] : $sec['titre_fr'];
      ?>
        <a href="#section-<?= $num ?>"><?= e($title) ?></a>
      <?php endforeach; ?>
    </aside>

    <article class="info-text">
      <?php foreach ($sections as $idx => $sec):
        $num = $idx + 1;
        $title = APP_LANG === 'en' ? $sec['titre_en'] : $sec['titre_fr'];
        $body  = APP_LANG === 'en' ? $sec['contenu_en'] : $sec['contenu_fr'];
      ?>
        <section id="section-<?= $num ?>">
          <h2><?= e($title) ?></h2>
          <p><?= nl2br(e($body)) ?></p>
          <?php if ($showLicenceLink && $num === 10): ?>
            <p style="margin-top:12px">
              <a class="text-link" href="<?= e(assetUrl('LICENCES-CONTENUS.txt')) ?>" target="_blank" rel="noopener">
                <?= e(tr('Consulter le fichier des licences des contenus (TXT)', 'View content licences file (TXT)')) ?>
              </a>
            </p>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>
    </article>
  </div>
</section>
