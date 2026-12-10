<?php
/** @var array<string, array<int, array<string, mixed>>> $groups */
/** @var int $totalItems */
/** @var string $searchQuery */
?>
<section class="info-main shell">
  <h1><?= e(tr('Questions fréquentes', 'Frequently asked questions')) ?></h1>
  <p class="info-lead">
    <?= e(tr('Retrouvez les réponses à vos questions sur RoueLibre (contenus chargés depuis MySQL).', 'Find answers to your questions about RoueLibre (loaded dynamically from MySQL).')) ?>
  </p>

  <div class="info-faq">
    <form class="info-search" method="get" action="<?= e(assetUrl('index.php')) ?>" id="faqForm" data-api="<?= e(routeUrl('api/faq')) ?>">
      <input type="hidden" name="page" value="faq"/>
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>
      </svg>
      <input id="faqSearch" name="q" type="search" autocomplete="off"
             value="<?= e($searchQuery) ?>"
             placeholder="<?= e(tr('Rechercher une question (ex. assurance, électrique, 24 h)…', 'Search a question (e.g. insurance, electric, 24 h)…')) ?>"
             aria-label="<?= e(tr('Rechercher dans la FAQ', 'Search the FAQ')) ?>"/>
      <button type="button" id="faqClear" <?= $searchQuery === '' ? 'hidden' : '' ?> aria-label="<?= e(tr('Effacer la recherche', 'Clear search')) ?>">×</button>
    </form>

    <div id="faqContainer">
      <?php foreach ($groups as $groupLabel => $rows): ?>
        <section class="faq-group">
          <h2><?= e($groupLabel) ?></h2>
          <?php foreach ($rows as $row): ?>
            <details>
              <summary><?= e(APP_LANG === 'en' ? $row['titre_en'] : $row['titre_fr']) ?></summary>
              <p><?= e(APP_LANG === 'en' ? $row['contenu_en'] : $row['contenu_fr']) ?></p>
            </details>
          <?php endforeach; ?>
        </section>
      <?php endforeach; ?>
    </div>

    <p id="faqEmpty" class="info-empty" role="status" <?= $totalItems > 0 ? 'hidden' : '' ?>>
      <?= e(tr('Aucun résultat ne correspond à votre recherche.', 'No results match your search.')) ?>
    </p>

    <div class="info-help">
      <p><?= e(tr('Vous ne trouvez pas la réponse à votre question ?', 'Can’t find the answer to your question?')) ?></p>
      <button type="button" class="primary" id="openContactFromFaq"><?= e(tr('Contacter l’assistance', 'Contact support')) ?></button>
    </div>
  </div>
</section>
