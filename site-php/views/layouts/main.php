<?php
/** @var string $pageTitle */
/** @var string $activePage */
/** @var string $content */
/** @var bool|null $useLeaflet */
$switchLang = APP_LANG === 'fr' ? 'en' : 'fr';
$langUrl = routeUrl($activePage ?: 'accueil', array_merge(
    array_filter($_GET, static fn($k) => !in_array($k, ['page', 'lang'], true), ARRAY_FILTER_USE_KEY),
    ['lang' => $switchLang]
));
?>
<!DOCTYPE html>
<html lang="<?= e(APP_LANG) ?>">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title><?= e($pageTitle ?? 'RoueLibre') ?></title>
  <link rel="icon" type="image/png" href="<?= e(assetUrl('assets/img/favicon.png')) ?>"/>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin=""/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <?php if (!empty($useLeaflet)): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
  <?php endif; ?>
  <link rel="stylesheet" href="<?= e(assetUrl('assets/css/style.css')) ?>"/>
</head>
<body data-lang="<?= e(APP_LANG) ?>" data-csrf="<?= e($_SESSION['csrf_token']) ?>" data-contact-api="<?= e(routeUrl('api/contact')) ?>">
  <noscript>
    <div class="nojs"><?= e(tr('Activez JavaScript pour profiter des fonctionnalités interactives (carte, géolocalisation, filtres).', 'Enable JavaScript to use interactive features (map, geolocation, filters).')) ?></div>
  </noscript>

  <header class="site-header">
    <div class="navrow">
      <a class="brand" href="<?= e(routeUrl('accueil')) ?>" aria-label="<?= e(tr('RoueLibre — accueil', 'RoueLibre — home')) ?>">
        <img src="<?= e(assetUrl('assets/img/logo-white.png')) ?>" alt="RoueLibre"/>
      </a>

      <nav id="mainNav" aria-label="<?= e(tr('Navigation principale', 'Main navigation')) ?>">
        <a class="navlink" href="<?= e(routeUrl('accueil')) ?>"<?= $activePage === 'accueil' ? ' aria-current="page"' : '' ?>><?= e(tr('Accueil', 'Home')) ?></a>
        <a class="navlink" href="<?= e(routeUrl('carte')) ?>"<?= $activePage === 'carte' ? ' aria-current="page"' : '' ?>><?= e(tr('Carte', 'Map')) ?></a>
        <a class="navlink" href="<?= e(routeUrl('faq')) ?>"<?= $activePage === 'faq' ? ' aria-current="page"' : '' ?>><?= e(tr('Aide / FAQ', 'Help / FAQ')) ?></a>
        <a class="navlink" href="<?= e(routeUrl('assistance')) ?>"<?= $activePage === 'assistance' ? ' aria-current="page"' : '' ?>><?= e(tr('Assistance', 'Support')) ?></a>
        <a class="navlink" href="<?= e(routeUrl('connexion')) ?>"<?= $activePage === 'connexion' ? ' aria-current="page"' : '' ?>><?= e(tr('Connexion', 'Sign in')) ?></a>
      </nav>

      <div class="nav-right">
        <button type="button" class="nav-icon" id="themeToggle"
                aria-label="<?= e(tr('Changer de thème', 'Switch theme')) ?>"
                title="<?= e(tr('Changer de thème', 'Switch theme')) ?>">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20.9 13.35A9 9 0 0 1 10.65 3.1a9 9 0 1 0 10.25 10.25Z"/>
          </svg>
        </button>

        <a class="nav-icon nav-lang" href="<?= e($langUrl) ?>"
           aria-label="<?= e(tr('Passer en anglais', 'Switch to French')) ?>"
           title="<?= e(tr('Passer en anglais', 'Switch to French')) ?>">
          <?= e(strtoupper($switchLang)) ?>
        </a>

        <button type="button" class="mobilemenu" id="menuToggle" aria-expanded="false" aria-controls="mainNav" aria-label="<?= e(tr('Ouvrir le menu', 'Open menu')) ?>">☰</button>
      </div>
    </div>
  </header>

  <main id="top">
    <?= $content ?>
  </main>

  <footer class="site-footer">
    <div class="shell">
      <div class="footgrid">
        <a class="footbrand" href="<?= e(routeUrl('accueil')) ?>" aria-label="RoueLibre">
          <img class="footlogo" src="<?= e(assetUrl('assets/img/logo-white.png')) ?>" alt="RoueLibre"/>
        </a>
        <div class="footlinks">
          <a href="<?= e(routeUrl('mentions')) ?>"<?= $activePage === 'mentions' ? ' aria-current="page"' : '' ?>><?= e(tr('Mentions légales', 'Legal notice')) ?></a>
          <a href="<?= e(routeUrl('confidentialite')) ?>"<?= $activePage === 'confidentialite' ? ' aria-current="page"' : '' ?>><?= e(tr('Confidentialité', 'Privacy')) ?></a>
          <a href="<?= e(routeUrl('faq')) ?>"<?= $activePage === 'faq' ? ' aria-current="page"' : '' ?>>FAQ</a>
          <a href="<?= e(routeUrl('cgu')) ?>"<?= $activePage === 'cgu' ? ' aria-current="page"' : '' ?>><?= e(tr('CGU', 'Terms')) ?></a>
        </div>
      </div>
      <div class="footbottom">
        <span>RoueLibre · <?= e(tr('Groupe 4C — ISEP (APP Informatique 2026-2027)', 'Group 4C — ISEP (APP Informatique 2026-2027)')) ?></span>
        <span><?= e(tr('Autopartage Paris intramuros · Assurance tous risques incluse', 'Paris intramuros car sharing · Comprehensive insurance included')) ?></span>
      </div>
    </div>
  </footer>

  <!-- Bouton Contact flottant global (enregistre réellement en BDD MySQL) -->
  <button type="button" class="contact-float" id="contactFloat" aria-haspopup="dialog" aria-label="Contact">
    CONTACT
  </button>

  <dialog id="contactPanel" class="rl-dialog" aria-labelledby="contactTitle">
    <div class="contact-head">
      <h3 id="contactTitle"><?= e(tr('Contacter l’assistance', 'Contact support')) ?></h3>
      <button type="button" class="contact-close" id="contactClose" aria-label="<?= e(tr('Fermer', 'Close')) ?>">×</button>
    </div>
    <p class="contact-note">
      <?= e(tr('Votre message est enregistré directement dans notre base de données. Notre équipe vous répondra par e-mail.', 'Your message is saved directly in our database. Our team will reply by email.')) ?>
    </p>
    <form class="contact-form" id="contactForm" novalidate>
      <label for="contactNom"><?= e(tr('Nom et prénom', 'Full name')) ?></label>
      <input type="text" id="contactNom" name="nom" maxlength="120" required placeholder="<?= e(tr('Ex. Camille Exemple', 'e.g. Camille Example')) ?>"/>

      <label for="contactEmail"><?= e(tr('Adresse e-mail', 'Email address')) ?></label>
      <input type="email" id="contactEmail" name="email" maxlength="254" required placeholder="exemple@domaine.fr"/>

      <label for="contactCategory"><?= e(tr('Catégorie (facultative)', 'Category (optional)')) ?></label>
      <select id="contactCategory" name="categorie">
        <option value=""><?= e(tr('Choisir une catégorie', 'Choose a category')) ?></option>
        <option value="account"><?= e(tr('Compte et permis', 'Account and licence')) ?></option>
        <option value="booking"><?= e(tr('Réservation', 'Booking')) ?></option>
        <option value="car"><?= e(tr('Véhicule', 'Vehicle')) ?></option>
        <option value="return"><?= e(tr('Trajet et restitution', 'Trip and return')) ?></option>
        <option value="other"><?= e(tr('Autre', 'Other')) ?></option>
      </select>

      <label for="contactSubject"><?= e(tr('Objet', 'Subject')) ?></label>
      <input type="text" id="contactSubject" name="objet" maxlength="140" required/>

      <label for="contactMessage"><?= e(tr('Message', 'Message')) ?></label>
      <textarea id="contactMessage" name="message" maxlength="2000" required></textarea>

      <p class="form-error" id="contactError" role="alert" hidden></p>
      <button type="submit" class="primary" id="contactSubmit"><?= e(tr('Envoyer', 'Send')) ?></button>
    </form>
  </dialog>

  <div class="contact-toast" id="contactToast" role="status" aria-live="polite" hidden>
    <strong id="toastTitle"></strong>
    <span id="toastSub"></span>
  </div>

  <?php if (!empty($useLeaflet)): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
  <?php endif; ?>
  <script src="<?= e(assetUrl('assets/js/app.js')) ?>"></script>
  <?php if (!empty($useLeaflet)): ?>
    <script src="<?= e(assetUrl('assets/js/carte.js')) ?>"></script>
  <?php endif; ?>
</body>
</html>
