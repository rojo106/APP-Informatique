/**
 * Scripts communs RoueLibre (thème clair/sombre, menu mobile, carrousel accueil,
 * recherche FAQ dynamique en BDD, et formulaire Contact relié à MySQL).
 */
(() => {
  'use strict';

  const lang = document.body.dataset.lang === 'en' ? 'en' : 'fr';
  const tr = (fr, en) => (lang === 'en' ? en : fr);

  // 1. Thème clair / sombre persisté dans localStorage
  const SUN = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>';
  const MOON = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.9 13.35A9 9 0 0 1 10.65 3.1a9 9 0 1 0 10.25 10.25Z"/></svg>';
  const themeBtn = document.getElementById('themeToggle');
  const savedTheme = (() => { try { return localStorage.getItem('rouelibre.theme'); } catch { return null; } })();
  const initialDark = savedTheme ? savedTheme === 'dark' : false; // clair par défaut pour respecter le blanc cassé #F7FAF8
  document.body.classList.toggle('dark', initialDark);

  function syncThemeIcon() {
    if (!themeBtn) return;
    const isDark = document.body.classList.contains('dark');
    themeBtn.innerHTML = isDark ? SUN : MOON;
    const label = isDark
      ? tr('Activer le thème clair', 'Switch to light theme')
      : tr('Activer le thème sombre', 'Switch to dark theme');
    themeBtn.title = label;
    themeBtn.setAttribute('aria-label', label);
  }
  syncThemeIcon();

  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      const next = !document.body.classList.contains('dark');
      document.body.classList.toggle('dark', next);
      try { localStorage.setItem('rouelibre.theme', next ? 'dark' : 'light'); } catch {}
      syncThemeIcon();
    });
  }

  // 2. Menu mobile
  const menuBtn = document.getElementById('menuToggle');
  const mainNav = document.getElementById('mainNav');
  if (menuBtn && mainNav) {
    menuBtn.addEventListener('click', () => {
      const open = mainNav.classList.toggle('open');
      menuBtn.setAttribute('aria-expanded', String(open));
    });
  }

  // 3. Carrousel véhicules sur la page d'accueil
  const rail = document.getElementById('vehicleRail');
  const prevBtn = document.getElementById('prevCar');
  const nextBtn = document.getElementById('nextCar');
  const countEl = document.getElementById('carCount');
  if (rail && prevBtn && nextBtn && countEl) {
    const cards = [...rail.querySelectorAll('.vehicle')];
    const updateCount = () => {
      if (!cards.length) return;
      const left = rail.scrollLeft;
      const visible = cards
        .map((c, i) => ({ i, start: c.offsetLeft - cards[0].offsetLeft, end: c.offsetLeft - cards[0].offsetLeft + c.offsetWidth }))
        .filter((c) => Math.min(c.end, left + rail.clientWidth) - Math.max(c.start, left) > cards[0].offsetWidth * 0.55);
      const first = (visible[0]?.i ?? 0) + 1;
      const last = (visible.at(-1)?.i ?? 0) + 1;
      countEl.textContent = (first === last ? `${first}` : `${first}–${last}`) + ` / ${cards.length}`;
    };
    const move = (dir) => {
      if (!cards.length) return;
      const step = cards[0].offsetWidth + 18;
      const max = rail.scrollWidth - rail.clientWidth;
      let next = rail.scrollLeft + dir * step;
      if (next > max + 4) next = 0;
      if (next < -4) next = max;
      rail.scrollTo({ left: Math.max(0, Math.min(max, next)), behavior: 'smooth' });
    };
    prevBtn.addEventListener('click', () => move(-1));
    nextBtn.addEventListener('click', () => move(1));
    rail.addEventListener('scroll', updateCount, { passive: true });
    window.addEventListener('resize', updateCount);
    updateCount();
  }

  // 4. Recherche dynamique FAQ (requête MySQL via ?page=api/faq)
  const faqForm = document.getElementById('faqForm');
  const faqInput = document.getElementById('faqSearch');
  const faqClear = document.getElementById('faqClear');
  const faqContainer = document.getElementById('faqContainer');
  const faqEmpty = document.getElementById('faqEmpty');
  if (faqForm && faqInput && faqContainer) {
    let faqTimer = null;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const runFaqSearch = async () => {
      const q = faqInput.value.trim();
      if (faqClear) faqClear.hidden = q === '';
      try {
        const res = await fetch(`${faqForm.dataset.api}&q=${encodeURIComponent(q)}`);
        const data = await res.json();
        if (!data.ok) return;
        const grouped = new Map();
        for (const item of data.items) {
          const g = lang === 'en' ? (item.groupe_en || 'General') : (item.groupe_fr || 'Général');
          if (!grouped.has(g)) grouped.set(g, []);
          grouped.get(g).push(item);
        }
        let html = '';
        for (const [label, rows] of grouped.entries()) {
          html += `<section class="faq-group"><h2>${esc(label)}</h2>`;
          for (const r of rows) {
            const t = lang === 'en' ? r.titre_en : r.titre_fr;
            const c = lang === 'en' ? r.contenu_en : r.contenu_fr;
            html += `<details${q ? ' open' : ''}><summary>${esc(t)}</summary><p>${esc(c)}</p></details>`;
          }
          html += '</section>';
        }
        faqContainer.innerHTML = html;
        if (faqEmpty) faqEmpty.hidden = data.count > 0;
      } catch {
        // En cas de coupure réseau, la soumission GET classique reste disponible
      }
    };

    faqInput.addEventListener('input', () => {
      clearTimeout(faqTimer);
      faqTimer = setTimeout(runFaqSearch, 180);
    });
    faqForm.addEventListener('submit', (e) => {
      e.preventDefault();
      runFaqSearch();
    });
    if (faqClear) {
      faqClear.addEventListener('click', () => {
        faqInput.value = '';
        runFaqSearch();
        faqInput.focus();
      });
    }
  }

  // 5. Scrollspy sommaire sur les pages légales
  const tocLinks = [...document.querySelectorAll('.info-toc a[href^="#section-"]')];
  if (tocLinks.length && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      for (const entry of entries) {
        if (entry.isIntersecting) {
          const id = '#' + entry.target.id;
          tocLinks.forEach((a) => {
            if (a.getAttribute('href') === id) a.setAttribute('aria-current', 'location');
            else a.removeAttribute('aria-current');
          });
        }
      }
    }, { rootMargin: '-20% 0px -70% 0px' });
    tocLinks.forEach((a) => {
      const sec = document.querySelector(a.getAttribute('href'));
      if (sec) observer.observe(sec);
    });
  }

  // 6. Toast & formulaire Contact global (enregistrement réel POST -> PHP/MySQL)
  const contactBtn = document.getElementById('contactFloat');
  const contactFromFaq = document.getElementById('openContactFromFaq');
  const contactPanel = document.getElementById('contactPanel');
  const contactClose = document.getElementById('contactClose');
  const contactForm = document.getElementById('contactForm');
  const contactError = document.getElementById('contactError');
  const contactSubmit = document.getElementById('contactSubmit');
  const toastEl = document.getElementById('contactToast');
  let toastTimer = null;

  function showToast(title, sub = '') {
    if (!toastEl) return;
    document.getElementById('toastTitle').textContent = title;
    document.getElementById('toastSub').textContent = sub;
    toastEl.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toastEl.hidden = true; }, 4200);
  }

  const openContact = () => {
    if (!contactPanel) return;
    if (contactError) contactError.hidden = true;
    if (!contactPanel.open) contactPanel.showModal();
  };
  if (contactBtn) contactBtn.addEventListener('click', openContact);
  if (contactFromFaq) contactFromFaq.addEventListener('click', openContact);
  if (contactClose && contactPanel) contactClose.addEventListener('click', () => contactPanel.close());
  if (contactPanel) {
    contactPanel.addEventListener('click', (e) => {
      if (e.target === contactPanel) contactPanel.close();
    });
  }

  if (contactForm && contactPanel) {
    contactForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (contactError) contactError.hidden = true;

      const payload = {
        csrf_token: document.body.dataset.csrf || '',
        nom: document.getElementById('contactNom').value.trim(),
        email: document.getElementById('contactEmail').value.trim(),
        categorie: document.getElementById('contactCategory').value,
        objet: document.getElementById('contactSubject').value.trim(),
        message: document.getElementById('contactMessage').value.trim(),
      };

      if (contactSubmit) contactSubmit.disabled = true;
      try {
        const res = await fetch(document.body.dataset.contactApi, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          if (contactError) {
            contactError.textContent = data.error || tr('Erreur lors de l’envoi.', 'Failed to send.');
            contactError.hidden = false;
          }
          return;
        }
        contactPanel.close();
        contactForm.reset();
        showToast(
          tr(`Demande envoyée (${data.reference}) !`, `Request saved (${data.reference})!`),
          data.message
        );
      } catch {
        if (contactError) {
          contactError.textContent = tr('Impossible de joindre le serveur.', 'Could not reach the server.');
          contactError.hidden = false;
        }
      } finally {
        if (contactSubmit) contactSubmit.disabled = false;
      }
    });
  }
})();
