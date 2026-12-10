<?php
/** @var array<string, int> $stats */
/** @var array<string, array<int, mixed>> $filterOptions */
?>
<section class="map-page shell"
         id="carteApp"
         data-api-vehicules="<?= e(routeUrl('api/vehicules')) ?>"
         data-login-url="<?= e(routeUrl('connexion')) ?>"
         data-models-json="<?= e(json_encode($filterOptions['modeles'], JSON_UNESCAPED_UNICODE)) ?>">
  <h1><?= e(tr('Trouvez votre véhicule', 'Find your vehicle')) ?></h1>
  <p class="map-lead">
    <?= e(tr(
      'Véhicules à boîte automatique disponibles en direct dans Paris intramuros — assurance tous risques incluse.',
      'Automatic vehicles available live across Paris intramuros — comprehensive insurance included.'
    )) ?>
  </p>

  <div class="mapsteps">
    <article>
      <div class="step-visual"><img src="<?= e(assetUrl('assets/img/step-book.png')) ?>" alt="" aria-hidden="true"/></div>
      <div class="step-copy">
        <h3><?= e(tr('Réserver', 'Book')) ?></h3>
        <p><?= e(tr('Choisissez votre véhicule près de votre position, vérifiez son tarif, puis réservez-le.', 'Choose a car near your location, check its rate, then book it.')) ?></p>
      </div>
    </article>
    <article>
      <div class="step-visual"><img src="<?= e(assetUrl('assets/img/step-drive.png')) ?>" alt="" aria-hidden="true"/></div>
      <div class="step-copy">
        <h3><?= e(tr('Voyager', 'Drive')) ?></h3>
        <p><?= e(tr('Roulez librement dans Paris jusqu’à ' . MAX_TRIP_HOURS . ' h — assurance incluse.', 'Drive freely in Paris for up to ' . MAX_TRIP_HOURS . ' h — insurance included.')) ?></p>
      </div>
    </article>
    <article>
      <div class="step-visual"><img src="<?= e(assetUrl('assets/img/step-return.png')) ?>" alt="" aria-hidden="true"/></div>
      <div class="step-copy">
        <h3><?= e(tr('Restituer', 'Return')) ?></h3>
        <p><?= e(tr('Garez-vous sur une place libre dans Paris et terminez le trajet depuis le site.', 'Park in a free space in Paris and end the trip on the website.')) ?></p>
      </div>
    </article>
  </div>

  <!-- Bandeau d'informations flotte + filtres rapides motorisation -->
  <div class="rl-map-strip" role="region" aria-label="<?= e(tr('Informations flotte', 'Fleet details')) ?>">
    <div class="rl-map-facts">
      <span><i></i><?= e(tr('100 % boîte automatique', '100% automatic')) ?></span>
      <span><i></i><?= e(tr('Assurance tous risques incluse', 'Insurance included')) ?></span>
      <span><i></i><?= e(tr('Durée max. : ' . MAX_TRIP_HOURS . ' h / trajet', 'Max. duration: ' . MAX_TRIP_HOURS . ' h / trip')) ?></span>
      <span class="rl-count-pill" id="liveCountPill"><?= (int)$stats['disponibles'] ?> <?= e(tr('disponibles', 'available')) ?></span>
    </div>
    <div class="rl-energy-chips" role="group" aria-label="<?= e(tr('Filtrer par motorisation', 'Filter by powertrain')) ?>">
      <button type="button" class="rl-chip" data-energy="" aria-pressed="true">
        <?= e(tr('Tout le parc', 'All vehicles')) ?> (<?= (int)$stats['disponibles'] ?>)
      </button>
      <button type="button" class="rl-chip" data-energy="electrique" aria-pressed="false">
        ⚡ <?= e(tr('Électriques', 'Electric')) ?> (<?= (int)$stats['electriques'] ?>)
      </button>
      <button type="button" class="rl-chip" data-energy="hybride" aria-pressed="false">
        <?= e(tr('Hybrides', 'Hybrid')) ?> (<?= (int)$stats['hybrides'] ?>)
      </button>
    </div>
  </div>

  <!-- Barre de statut géolocalisation réelle -->
  <div class="rl-geo-bar" id="geoBar" role="status" aria-live="polite">
    <div class="rl-geo-text">
      <span class="geo-dot-icon" aria-hidden="true"></span>
      <span id="geoMessage"><?= e(tr('Localisation en cours… Autorisez l’accès à votre position dans le navigateur.', 'Locating you… Allow location access in your browser.')) ?></span>
    </div>
    <div class="rl-geo-actions">
      <button type="button" class="rl-geo-btn" id="btnNearest" hidden><?= e(tr('Voiture la plus proche', 'Nearest car')) ?></button>
      <button type="button" class="rl-geo-btn rl-geo-btn-primary" id="btnLocate"><?= e(tr('Ma position', 'My location')) ?></button>
    </div>
  </div>

  <p id="addressFeedback" class="address-feedback" role="status" hidden></p>

  <!-- Barre de recherche adresse + filtres dynamiques MySQL -->
  <div class="maptoolbar">
    <form class="address-search" id="addressForm">
      <input type="search" id="address" aria-label="<?= e(tr('Rechercher une adresse à Paris', 'Search an address in Paris')) ?>" placeholder="<?= e(tr('Rechercher une adresse à Paris…', 'Search an address in Paris…')) ?>"/>
      <button type="submit" aria-label="<?= e(tr('Rechercher', 'Search')) ?>">
        <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>
        </svg>
      </button>
    </form>

    <select id="filterMarque" aria-label="<?= e(tr('Marque', 'Brand')) ?>">
      <option value=""><?= e(tr('Marque', 'Brand')) ?></option>
      <?php foreach ($filterOptions['marques'] as $m): ?>
        <option value="<?= e($m) ?>"><?= e($m) ?></option>
      <?php endforeach; ?>
    </select>

    <select id="filterModele" aria-label="<?= e(tr('Modèle', 'Model')) ?>">
      <option value=""><?= e(tr('Modèle', 'Model')) ?></option>
      <?php foreach ($filterOptions['modeles'] as $mod): ?>
        <option value="<?= e($mod['modele']) ?>"><?= e($mod['modele']) ?></option>
      <?php endforeach; ?>
    </select>

    <select id="filterTarif" aria-label="<?= e(tr('Tarif', 'Rate')) ?>">
      <option value=""><?= e(tr('Tarif', 'Rate')) ?></option>
      <?php foreach ($filterOptions['tarifs'] as $t): ?>
        <option value="<?= e(number_format((float)$t, 2, '.', '')) ?>"><?= e(formatMoney((float)$t)) ?>/min</option>
      <?php endforeach; ?>
    </select>

    <select id="filterArr" aria-label="<?= e(tr('Arrondissement', 'District')) ?>">
      <option value=""><?= e(tr('Arrondissement', 'District')) ?></option>
      <?php foreach ($filterOptions['arrondissements'] as $arr): ?>
        <option value="<?= (int)$arr ?>"><?= (int)$arr ?><?= APP_LANG === 'fr' ? ($arr === 1 ? 'er' : 'e') : '' ?></option>
      <?php endforeach; ?>
    </select>

    <button type="button" class="filter-reset" id="resetFilters"
            title="<?= e(tr('Réinitialiser les filtres', 'Reset filters')) ?>"
            aria-label="<?= e(tr('Réinitialiser les filtres', 'Reset filters')) ?>">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M3 11a9 9 0 1 1 2.64 6.36M3 4v7h7"/>
      </svg>
    </button>
  </div>

  <!-- Conteneur carte interactive -->
  <div class="mapframe">
    <div id="leafletMap" class="leaflet-host" aria-label="<?= e(tr('Carte interactive des véhicules disponibles à Paris', 'Interactive map of available cars in Paris')) ?>"></div>
    <div id="offlineFallback" class="offline-fallback" hidden>
      <p><?= e(tr('Fonds de carte externes indisponibles — affichage de la liste des véhicules :', 'External map tiles unavailable — displaying vehicle list:')) ?></p>
      <div id="offlineList" class="offline-list"></div>
    </div>

    <div class="map-floating-tools">
      <button type="button" class="map-tool-btn" id="btnRecenterParis"
              title="<?= e(tr('Recentrer sur Paris', 'Recenter on Paris')) ?>"
              aria-label="<?= e(tr('Recentrer sur Paris', 'Recenter on Paris')) ?>">
        Paris
      </button>
      <button type="button" class="map-tool-btn map-tool-geo" id="btnLocateMap"
              title="<?= e(tr('Centrer sur ma position réelle', 'Center on my real location')) ?>"
              aria-label="<?= e(tr('Centrer sur ma position réelle', 'Center on my real location')) ?>">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3"/>
        </svg>
      </button>
    </div>
  </div>

  <div class="maplegend">
    <span><i class="legend-avail"></i><?= e(tr('Véhicule disponible', 'Available vehicle')) ?></span>
    <span><i class="legend-user"></i><?= e(tr('Votre position réelle', 'Your real location')) ?></span>
    <span><b class="legend-zone"></b><?= e(tr('Zone de service (Paris intramuros)', 'Service area (Paris intramuros)')) ?></span>
  </div>
</section>

<!-- Modale info réservation (Lot 2) -->
<dialog id="reserveNotice" class="rl-dialog" aria-labelledby="reserveNoticeTitle">
  <div class="contact-head">
    <h3 id="reserveNoticeTitle"><?= e(tr('Réserver ce véhicule', 'Book this vehicle')) ?></h3>
    <button type="button" class="contact-close" id="reserveNoticeClose" aria-label="<?= e(tr('Fermer', 'Close')) ?>">×</button>
  </div>
  <p id="reserveNoticeBody" class="contact-note"></p>
  <div class="dialog-actions">
    <button type="button" class="secondary" id="reserveNoticeOk"><?= e(tr('Fermer', 'Close')) ?></button>
    <a class="primary" href="<?= e(routeUrl('connexion')) ?>"><?= e(tr('Se connecter', 'Sign in')) ?></a>
  </div>
</dialog>
