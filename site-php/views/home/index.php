<?php
/** @var array<string, int> $stats */
/** @var array<int, array<string, mixed>> $featured */
/** @var array<int, array<string, mixed>> $homeFaq */
?>
<section class="hero">
  <img class="hero-photo"
       src="https://upload.wikimedia.org/wikipedia/commons/3/34/Rue_Docteur_Goujon_-_Paris_XII_%28FR75%29_-_2021-06-04_-_2.jpg"
       alt="<?= e(tr('Rue parisienne bordée de voitures', 'Parisian street lined with cars')) ?>"
       decoding="async" fetchpriority="high"/>
  <div class="hero-shade"></div>
  <div class="shell heroinner">
    <div class="hero-copy">
      <p class="hero-kicker"><?= e(tr('Autopartage à Paris · Flotte électrique & boîte automatique', 'Car sharing in Paris · Automatic & electric fleet')) ?></p>
      <h1><?= e(tr('Votre voiture, quand vous en avez besoin.', 'Your car, whenever you need it.')) ?></h1>
      <p class="hero-description">
        <?= e(tr(
          'Réservez un véhicule parmi ' . $stats['disponibles'] . ' voitures disponibles en direct sur la carte et déplacez-vous librement dans Paris intramuros.',
          'Book one of ' . $stats['disponibles'] . ' cars currently available live on the map and move freely across Paris.'
        )) ?>
      </p>
      <div class="actions">
        <a class="primary" href="<?= e(routeUrl('carte')) ?>"><?= e(tr('Voir la carte en direct', 'Open live map')) ?></a>
        <a class="secondary" href="#how"><?= e(tr('Comment ça marche ?', 'How does it work?')) ?></a>
      </div>
      <div class="rl-hero-pills" aria-label="<?= e(tr('Garanties clés', 'Key guarantees')) ?>">
        <span class="rl-hero-pill"><b></b><?= e($stats['disponibles']) ?> <?= e(tr('véhicules disponibles', 'vehicles available')) ?></span>
        <span class="rl-hero-pill"><b></b><?= e(tr('100 % boîte automatique · Gamme électrique', '100% automatic · Electric range')) ?></span>
        <span class="rl-hero-pill"><b></b><?= e(tr('Assurance tous risques incluse', 'Comprehensive insurance included')) ?></span>
        <span class="rl-hero-pill"><b></b><?= e(tr('Durée max. : ' . MAX_TRIP_HOURS . ' h / trajet', 'Max. duration: ' . MAX_TRIP_HOURS . ' h / trip')) ?></span>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="shell">
    <h2><?= e(tr('La voiture, à votre rythme.', 'A car, on your terms.')) ?></h2>
    <p class="lead"><?= e(tr('Un déplacement imprévu, un rendez-vous ou une sortie en ville ? Retrouvez le véhicule adapté à vos besoins.', 'A last-minute errand, a meeting or a day out? Find the vehicle that suits your needs.')) ?></p>
    <div class="features">
      <article class="feature">
        <h3><?= e(tr('Réservez immédiatement', 'Book instantly')) ?></h3>
        <p><?= e(tr('Consultez les disponibilités en temps réel sur la carte et repérez la voiture la plus proche de votre position.', 'Check real-time availability on the map and find the car closest to your real location.')) ?></p>
      </article>
      <article class="feature">
        <h3><?= e(tr('Paris en toute liberté', 'Freedom across Paris')) ?></h3>
        <p><?= e(tr('Prenez un véhicule disponible et restituez-le dans la zone de service, à Paris intramuros.', 'Pick up an available car and return it within the Paris city service area.')) ?></p>
      </article>
      <article class="feature">
        <h3><?= e(tr('Un tarif clair', 'Clear pricing')) ?></h3>
        <p><?= e(tr('Le tarif à la minute est visible avant la réservation. Aucun frais caché ni paiement réel dans ce prototype.', 'The per-minute rate is shown before booking. No hidden fees or real payments in this prototype.')) ?></p>
      </article>
      <article class="feature">
        <span class="rl-feature-tag"><?= e(tr('Motorisation', 'Powertrain')) ?></span>
        <h3><?= e(tr('Électrique & automatique', 'Electric & automatic')) ?></h3>
        <p><?= e(tr('Tous nos véhicules disposent d’une boîte automatique, avec un parc pensé autour de la mobilité électrique et hybride en ville.', 'Every car features an automatic gearbox, with a fleet designed around zero-emission electric and hybrid urban driving.')) ?></p>
      </article>
      <article class="feature">
        <span class="rl-feature-tag"><?= e(tr('Protection', 'Coverage')) ?></span>
        <h3><?= e(tr('Assurance incluse', 'Insurance included')) ?></h3>
        <p><?= e(tr('Chaque trajet inclut une assurance tous risques (responsabilité civile, dommages, vol et assistance 24h/24) sans surcoût.', 'Comprehensive cover (third-party, damage, theft and 24/7 roadside assistance) is included at no extra charge.')) ?></p>
      </article>
      <article class="feature">
        <span class="rl-feature-tag"><?= e(tr('Souplesse', 'Flexibility')) ?></span>
        <h3><?= e(tr('Durée max. ' . MAX_TRIP_HOURS . ' h', 'Up to ' . MAX_TRIP_HOURS . ' h per trip')) ?></h3>
        <p><?= e(tr('Louez pour un court trajet de quelques minutes ou toute la journée, jusqu’à ' . MAX_TRIP_HOURS . ' heures consécutives dans Paris intramuros.', 'Borrow a car for a quick 10-minute ride or a full day, up to ' . MAX_TRIP_HOURS . ' consecutive hours within Paris.')) ?></p>
      </article>
    </div>
  </div>
</section>

<section class="section soft" id="how">
  <div class="shell">
    <h2><?= e(tr('Quatre étapes, et vous êtes en route.', 'Four steps and you’re on your way.')) ?></h2>
    <div class="steps">
      <article class="step">
        <div class="stepno">01</div>
        <h3><?= e(tr('Créez votre compte', 'Create your account')) ?></h3>
        <p><?= e(tr('Connectez-vous par e-mail (sans mot de passe) et faites valider votre permis de conduire.', 'Sign in by email (no password) and have your driving licence approved.')) ?></p>
      </article>
      <article class="step">
        <div class="stepno">02</div>
        <h3><?= e(tr('Réservez une voiture', 'Book a car')) ?></h3>
        <p><?= e(tr('Sélectionnez un point vert sur la carte autour de votre position et bloquez le véhicule.', 'Select a green marker near your location on the map and reserve the vehicle.')) ?></p>
      </article>
      <article class="step">
        <div class="stepno">03</div>
        <h3><?= e(tr('Prenez la route', 'Hit the road')) ?></h3>
        <p><?= e(tr('Validez le QR code / code véhicule et prenez les quatre photos de départ.', 'Confirm the QR / vehicle code and take the four departure photographs.')) ?></p>
      </article>
      <article class="step">
        <div class="stepno">04</div>
        <h3><?= e(tr('Terminez votre trajet', 'Finish your trip')) ?></h3>
        <p><?= e(tr('Garez-vous dans Paris intramuros, prenez les photos de retour et laissez votre avis.', 'Park within Paris city limits, take the four return photos and leave a review.')) ?></p>
      </article>
    </div>
    <div class="actions center" style="margin-top:42px">
      <a class="primary" href="<?= e(routeUrl('carte')) ?>"><?= e(tr('Trouver une voiture près de moi', 'Find a car near me')) ?></a>
    </div>
  </div>
</section>

<section class="section">
  <div class="shell">
    <h2><?= e(tr('À chaque trajet, sa voiture.', 'A car for every journey.')) ?></h2>
    <p class="lead"><?= e(tr('Parc chargé en direct depuis la base de données (' . $stats['total'] . ' véhicules répartis dans les 20 arrondissements).', 'Fleet loaded live from the database (' . $stats['total'] . ' vehicles across all 20 Paris districts).')) ?></p>

    <div class="vehicles" id="vehicleRail" tabindex="0" aria-label="<?= e(tr('Modèles disponibles', 'Available models')) ?>">
      <?php foreach ($featured as $car):
        $mot = (string)$car['motorisation'];
        $cat = APP_LANG === 'en' ? $car['categorie_en'] : $car['categorie_fr'];
      ?>
        <article class="vehicle">
          <div class="photo-wrap">
            <img src="<?= e($car['photo_url']) ?>" alt="<?= e($car['marque'] . ' ' . $car['modele']) ?>" loading="lazy" decoding="async"/>
          </div>
          <div class="vehicleinfo">
            <div class="vehicle-head">
              <h3><?= e($cat) ?></h3>
              <span class="avail-pill"><?= (int)$car['nb_disponibles'] ?> <?= e(tr('dispo.', 'avail.')) ?></span>
            </div>
            <p class="vehicle-model"><?= e($car['marque'] . ' ' . $car['modele']) ?></p>
            <div class="rl-badges">
              <?php if ($mot === 'electrique'): ?>
                <span class="rl-badge rl-badge-elec">⚡ <?= e(tr('100 % électrique', '100% electric')) ?></span>
              <?php elseif ($mot === 'hybride'): ?>
                <span class="rl-badge rl-badge-hyb"><?= e(tr('Hybride', 'Hybrid')) ?></span>
              <?php elseif ($mot === 'hybride_leger'): ?>
                <span class="rl-badge rl-badge-hyb"><?= e(tr('Hybride léger', 'Mild hybrid')) ?></span>
              <?php else: ?>
                <span class="rl-badge"><?= e(tr('Crit’Air 1', 'Low emission')) ?></span>
              <?php endif; ?>
              <span class="rl-badge rl-badge-auto"><?= e(tr('Automatique', 'Automatic')) ?></span>
            </div>
            <div class="rate">
              <?= e(tr('À partir de', 'From')) ?> <strong><?= e(formatMoney((float)$car['tarif_min'])) ?></strong> / min
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="carousel-controls">
      <button type="button" id="prevCar" aria-label="<?= e(tr('Précédent', 'Previous')) ?>">‹</button>
      <span id="carCount" aria-live="polite">1–2 / <?= count($featured) ?></span>
      <button type="button" id="nextCar" aria-label="<?= e(tr('Suivant', 'Next')) ?>">›</button>
    </div>
    <p class="rl-fleet-note">
      <?= e(tr('Tous les véhicules du parc sont équipés d’une boîte automatique. Le service cible un déploiement 100 % électrique dans Paris intramuros.', 'All vehicles in our fleet feature an automatic transmission. Our target Paris fleet is 100% electric.')) ?>
    </p>
    <div class="actions center" style="margin-top:34px">
      <a class="secondary" href="<?= e(routeUrl('carte')) ?>"><?= e(tr('Explorer les ' . $stats['disponibles'] . ' voitures disponibles', 'Explore all ' . $stats['disponibles'] . ' available cars')) ?></a>
    </div>
  </div>
</section>

<section class="section price">
  <div class="shell center-text">
    <h2><?= e(tr('Des tarifs pour chaque trajet', 'Rates for every trip')) ?></h2>
    <p class="lead"><?= e(tr('Le prix à la minute est indiqué avant chaque réservation.', 'The per-minute rate is shown before every booking.')) ?></p>
    <div class="rl-price-note">
      <span><?= e(tr('Assurance tous risques incluse', 'Comprehensive insurance included')) ?></span>
      <span><?= e(tr('Stationnement dans Paris intramuros', 'Parking within Paris city limits')) ?></span>
      <span><?= e(tr('Durée maximale : ' . MAX_TRIP_HOURS . ' h par trajet', 'Maximum duration: ' . MAX_TRIP_HOURS . ' h per trip')) ?></span>
    </div>
    <div class="rate-grid">
      <article>
        <h3><?= e(tr('Citadines', 'City cars')) ?></h3>
        <p class="example-rate"><?= e(formatMoney(0.55)) ?></p>
        <span>/ min</span>
        <p><?= e(tr('Ex. Toyota Yaris, Renault Clio', 'e.g. Toyota Yaris, Renault Clio')) ?></p>
      </article>
      <article>
        <h3><?= e(tr('SUV & Électriques', 'SUVs & Electric')) ?></h3>
        <p class="example-rate"><?= e(formatMoney(1.25)) ?></p>
        <span>/ min</span>
        <p><?= e(tr('Ex. Peugeot 3008, Tesla Model 3', 'e.g. Peugeot 3008, Tesla Model 3')) ?></p>
      </article>
      <article>
        <h3><?= e(tr('Premium', 'Premium')) ?></h3>
        <p class="example-rate"><?= e(formatMoney(1.95)) ?></p>
        <span>/ min</span>
        <p><?= e(tr('Ex. Mercedes-Benz Classe A', 'e.g. Mercedes-Benz Classe A')) ?></p>
      </article>
    </div>
    <a class="primary" href="<?= e(routeUrl('carte')) ?>"><?= e(tr('Voir les véhicules', 'View vehicles')) ?></a>
  </div>
</section>

<section class="section">
  <div class="shell center-text">
    <h2><?= e(tr('Questions fréquentes', 'Frequently asked questions')) ?></h2>
    <div class="faq">
      <?php foreach ($homeFaq as $q): ?>
        <details>
          <summary><?= e(APP_LANG === 'en' ? $q['titre_en'] : $q['titre_fr']) ?></summary>
          <p><?= e(APP_LANG === 'en' ? $q['contenu_en'] : $q['contenu_fr']) ?></p>
        </details>
      <?php endforeach; ?>
    </div>
    <a class="secondary" href="<?= e(routeUrl('faq')) ?>"><?= e(tr('Voir toute la FAQ', 'See all FAQs')) ?></a>
  </div>
</section>

<div class="cta">
  <div class="shell cta-inner">
    <div>
      <h2><?= e(tr('Prêt à prendre la route ?', 'Ready to hit the road?')) ?></h2>
      <p><?= e(tr('Localisez-vous et découvrez les véhicules disponibles autour de vous à Paris.', 'Use your location to find available vehicles near you in Paris.')) ?></p>
    </div>
    <a class="primary" href="<?= e(routeUrl('carte')) ?>"><?= e(tr('Ouvrir la carte', 'Open the map')) ?></a>
  </div>
</div>
