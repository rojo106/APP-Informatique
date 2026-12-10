/**
 * Carte interactive dynamique RoueLibre (Leaflet + API PHP/MySQL + géolocalisation réelle).
 * - Charge les véhicules disponibles depuis ?page=api/vehicules (MySQL)
 * - Affiche la position GPS réelle de l'utilisateur (navigator.geolocation)
 * - Calcule la distance réelle (Haversine) et le véhicule disponible le plus proche
 * - Grise tout ce qui est hors de Paris intramuros (règle RG01)
 */
(() => {
  'use strict';

  const app = document.getElementById('carteApp');
  if (!app) return;

  const lang = document.body.dataset.lang === 'en' ? 'en' : 'fr';
  const tr = (fr, en) => (lang === 'en' ? en : fr);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const formatRate = (n) => (lang === 'en'
    ? '€' + Number(n).toFixed(2)
    : Number(n).toFixed(2).replace('.', ',') + ' €');

  const PARIS_CENTER = [48.8566, 2.3522];
  // Polygone simplifié du périphérique parisien (Paris intramuros — RG01)
  const PARIS_RING = [
    [48.9021, 2.3185], [48.9020, 2.3490], [48.9006, 2.3855], [48.8878, 2.4040],
    [48.8725, 2.4135], [48.8548, 2.4162], [48.8365, 2.4128], [48.8260, 2.3982],
    [48.8172, 2.3715], [48.8156, 2.3410], [48.8180, 2.3120], [48.8268, 2.2880],
    [48.8368, 2.2630], [48.8510, 2.2530], [48.8665, 2.2595], [48.8812, 2.2755],
    [48.8935, 2.2970], [48.9021, 2.3185],
  ];
  const WORLD_RING = [[-90, -180], [-90, 180], [90, 180], [90, -180], [-90, -180]];

  const apiUrl = app.dataset.apiVehicules;
  const allModels = (() => { try { return JSON.parse(app.dataset.modelsJson || '[]'); } catch { return []; } })();

  const elMarque = document.getElementById('filterMarque');
  const elModele = document.getElementById('filterModele');
  const elTarif = document.getElementById('filterTarif');
  const elArr = document.getElementById('filterArr');
  const elReset = document.getElementById('resetFilters');
  const elCountPill = document.getElementById('liveCountPill');
  const chips = [...document.querySelectorAll('.rl-chip[data-energy]')];
  const geoBar = document.getElementById('geoBar');
  const geoMsg = document.getElementById('geoMessage');
  const btnLocate = document.getElementById('btnLocate');
  const btnLocateMap = document.getElementById('btnLocateMap');
  const btnNearest = document.getElementById('btnNearest');
  const btnRecenterParis = document.getElementById('btnRecenterParis');
  const addressForm = document.getElementById('addressForm');
  const addressInput = document.getElementById('address');
  const addressFeedback = document.getElementById('addressFeedback');
  const reserveDialog = document.getElementById('reserveNotice');
  const reserveBody = document.getElementById('reserveNoticeBody');

  if (reserveDialog) {
    document.getElementById('reserveNoticeClose')?.addEventListener('click', () => reserveDialog.close());
    document.getElementById('reserveNoticeOk')?.addEventListener('click', () => reserveDialog.close());
    reserveDialog.addEventListener('click', (e) => { if (e.target === reserveDialog) reserveDialog.close(); });
  }

  let activeEnergy = '';
  let currentVehicles = [];
  let userPos = null; // { lat, lon, accuracy }
  let hasCenteredOnUserOnce = false;
  let watchId = null;

  // Distance Haversine en mètres
  function distanceMeters(lat1, lon1, lat2, lon2) {
    const R = 6371000;
    const toRad = (d) => (d * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a = Math.sin(dLat / 2) ** 2
      + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
    return 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  }

  function formatDistance(meters) {
    if (meters < 1000) {
      const m = Math.round(meters / 10) * 10 || Math.round(meters);
      const walkMin = Math.max(1, Math.round(meters / 80)); // ~4,8 km/h
      return {
        short: `${m} m`,
        full: tr(`À ${m} m · ~${walkMin} min à pied`, `${m} m away · ~${walkMin} min walk`),
      };
    }
    const km = (meters / 1000).toFixed(1).replace('.', lang === 'en' ? '.' : ',');
    return {
      short: `${km} km`,
      full: tr(`À ${km} km de votre position`, `${km} km from your location`),
    };
  }

  // Test point-in-polygon (ray casting) pour Paris intramuros
  function isInsideParis(lat, lon) {
    let inside = false;
    for (let i = 0, j = PARIS_RING.length - 1; i < PARIS_RING.length; j = i++) {
      const xi = PARIS_RING[i][0], yi = PARIS_RING[i][1];
      const xj = PARIS_RING[j][0], yj = PARIS_RING[j][1];
      const intersect = ((yi > lon) !== (yj > lon))
        && (lat < ((xj - xi) * (lon - yi)) / (yj - yi) + xi);
      if (intersect) inside = !inside;
    }
    return inside;
  }

  function badgesHtml(v) {
    let b1 = `<span class="rl-badge">${tr('Crit’Air 1', 'Low emission')}</span>`;
    if (v.motorisation === 'electrique') {
      b1 = `<span class="rl-badge rl-badge-elec">⚡ ${tr('100 % électrique', '100% electric')}</span>`;
    } else if (v.motorisation === 'hybride') {
      b1 = `<span class="rl-badge rl-badge-hyb">${tr('Hybride', 'Hybrid')}</span>`;
    } else if (v.motorisation === 'hybride_leger') {
      b1 = `<span class="rl-badge rl-badge-hyb">${tr('Hybride léger', 'Mild hybrid')}</span>`;
    }
    return `<div class="rl-badges">${b1}<span class="rl-badge">${tr('Automatique', 'Automatic')}</span></div>`;
  }

  function popupHtml(v) {
    const postal = '750' + String(v.arrondissement).padStart(2, '0');
    let distLine = '';
    if (userPos) {
      const d = distanceMeters(userPos.lat, userPos.lon, v.latitude, v.longitude);
      distLine = `<div class="rl-popup-dist">📍 ${esc(formatDistance(d).full)}</div>`;
    }
    return `
      <div class="rl-popup-card">
        ${v.photo_url ? `<img src="${esc(v.photo_url)}" alt="${esc(v.marque + ' ' + v.modele)}" loading="lazy"/>` : ''}
        <div class="rl-popup-body">
          <h3>${esc(v.marque)} ${esc(v.modele)}</h3>
          <div class="rl-popup-plate">${esc(v.immatriculation)}</div>
          ${badgesHtml(v)}
          <p class="rl-popup-addr">${esc(v.adresse)}, ${postal} Paris</p>
          ${distLine}
          <div class="rl-popup-meta">
            <strong>${esc(formatRate(v.tarif_minute))} / min</strong>
            <small>${v.places} ${tr('places', 'seats')} · ~${v.autonomie_km} km</small>
          </div>
          <div class="rl-popup-reassure">
            ${tr('Assurance tous risques incluse · Durée max. 24 h', 'Comprehensive insurance included · Max. 24 h')}
          </div>
          <button type="button" class="primary js-reserve-btn" data-id="${v.id}" data-label="${esc(v.marque + ' ' + v.modele + ' (' + v.immatriculation + ')')}">
            ${tr('Réserver maintenant', 'Book now')}
          </button>
        </div>
      </div>`;
  }

  // Initialisation Leaflet (ou mode liste si CDN inaccessible hors ligne)
  let map = null;
  let vehicleLayer = null;
  let markersById = new Map();
  let userMarker = null;
  let userCircle = null;
  let searchPin = null;

  if (typeof window.L !== 'undefined') {
    map = L.map('leafletMap', {
      center: PARIS_CENTER,
      zoom: 12,
      minZoom: 5,
      maxZoom: 18,
      zoomControl: true,
    });

    // Fonds de carte : Plan IGN v2 (haute précision Paris) avec secours OpenStreetMap
    const ignLayer = L.tileLayer(
      'https://data.geopf.fr/wmts?SERVICE=WMTS&REQUEST=GetTile&VERSION=1.0.0&LAYER=GEOGRAPHICALGRIDSYSTEMS.PLANIGNV2&STYLE=normal&FORMAT=image/png&TILEMATRIXSET=PM&TILEMATRIX={z}&TILEROW={y}&TILECOL={x}',
      { attribution: '© <a href="https://www.ign.fr/" target="_blank" rel="noopener">IGN</a>', maxZoom: 18 }
    );
    const osmLayer = L.tileLayer(
      'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
      { attribution: '© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>', maxZoom: 19 }
    );
    let tileErrs = 0;
    ignLayer.on('tileerror', () => {
      tileErrs++;
      if (tileErrs === 4 && map.hasLayer(ignLayer)) {
        map.removeLayer(ignLayer);
        osmLayer.addTo(map);
      }
    });
    ignLayer.addTo(map);

    // Masque grisé hors Paris intramuros (RG01) + bordure rouge #C62828
    L.polygon([WORLD_RING, PARIS_RING], {
      stroke: false,
      fillColor: '#173B35',
      fillOpacity: 0.16,
      interactive: false,
    }).addTo(map);

    L.polyline(PARIS_RING, {
      color: '#C62828',
      weight: 2.2,
      dashArray: '7, 6',
      opacity: 0.9,
      interactive: false,
    }).addTo(map);

    vehicleLayer = L.layerGroup().addTo(map);

    // Délégation clic sur le bouton "Réserver maintenant" dans le pop-up
    map.on('popupopen', (ev) => {
      const btn = ev.popup.getElement()?.querySelector('.js-reserve-btn');
      if (!btn || !reserveDialog) return;
      btn.addEventListener('click', () => {
        if (reserveBody) {
          reserveBody.textContent = tr(
            `Vous avez sélectionné : ${btn.dataset.label}. Connectez-vous avec votre compte validé pour lancer la réservation en base de données (3 minutes + 4 photos — activée au Lot 2).`,
            `You selected: ${btn.dataset.label}. Sign in with an approved account to start the live database booking (3 minutes + 4 photos — enabled in Phase 2).`
          );
        }
        reserveDialog.showModal();
      });
    });
  } else {
    document.getElementById('leafletMap').hidden = true;
    document.getElementById('offlineFallback').hidden = false;
  }

  function renderVehicles(list) {
    currentVehicles = list;
    if (elCountPill) {
      elCountPill.textContent = `${list.length} ${list.length > 1 ? tr('disponibles', 'available') : tr('disponible', 'available')}`;
    }

    if (map && vehicleLayer) {
      vehicleLayer.clearLayers();
      markersById.clear();

      const carIcon = L.divIcon({
        className: 'rl-marker-wrap',
        html: '<span class="rl-car-dot"></span>',
        iconSize: [14, 14],
        iconAnchor: [7, 7],
        popupAnchor: [0, -10],
      });

      for (const v of list) {
        const marker = L.marker([v.latitude, v.longitude], {
          icon: carIcon,
          title: `${v.marque} ${v.modele} — ${v.adresse}`,
          alt: `${v.marque} ${v.modele}`,
        });
        marker.bindPopup(() => popupHtml(v), { maxWidth: 310 });
        marker.addTo(vehicleLayer);
        markersById.set(v.id, { marker, vehicle: v });
      }
    } else {
      const box = document.getElementById('offlineList');
      if (box) {
        box.innerHTML = list.map((v) => `
          <div class="offline-item">
            <strong>${esc(v.marque)} ${esc(v.modele)}</strong> (${esc(v.immatriculation)})<br/>
            ${esc(v.adresse)}, 750${String(v.arrondissement).padStart(2, '0')} Paris<br/>
            ${esc(formatRate(v.tarif_minute))}/min · ${esc(v.motorisation)}
          </div>`).join('');
      }
    }

    refreshGeoNearestBanner();
  }

  // Chargement AJAX depuis l'API PHP/MySQL (?page=api/vehicules)
  async function loadVehicles() {
    const params = new URLSearchParams();
    if (elMarque.value) params.set('marque', elMarque.value);
    if (elModele.value) params.set('modele', elModele.value);
    if (elTarif.value) params.set('tarif', elTarif.value);
    if (elArr.value) params.set('arrondissement', elArr.value);
    if (activeEnergy) params.set('motorisation', activeEnergy);

    const qs = params.toString();
    const url = apiUrl + (qs ? '&' + qs : '');
    try {
      const res = await fetch(url, { headers: { Accept: 'application/json' } });
      const data = await res.json();
      if (data.ok && Array.isArray(data.vehicules)) {
        renderVehicles(data.vehicules);
      }
    } catch {
      if (elCountPill) elCountPill.textContent = tr('Erreur chargement', 'Load error');
    }
  }

  // Synchronisation liste des modèles selon la marque sélectionnée
  function syncModelOptions() {
    const brand = elMarque.value;
    const prev = elModele.value;
    const subset = brand ? allModels.filter((m) => m.marque === brand) : allModels;
    const unique = [...new Set(subset.map((m) => m.modele))];
    elModele.replaceChildren(
      new Option(tr('Modèle', 'Model'), ''),
      ...unique.map((mod) => new Option(mod, mod))
    );
    if (unique.includes(prev)) elModele.value = prev;
  }

  elMarque.addEventListener('change', () => { syncModelOptions(); loadVehicles(); });
  elModele.addEventListener('change', loadVehicles);
  elTarif.addEventListener('change', loadVehicles);
  elArr.addEventListener('change', loadVehicles);

  chips.forEach((btn) => {
    btn.addEventListener('click', () => {
      activeEnergy = btn.dataset.energy || '';
      chips.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
      loadVehicles();
    });
  });

  elReset.addEventListener('click', () => {
    activeEnergy = '';
    chips.forEach((b) => b.setAttribute('aria-pressed', String((b.dataset.energy || '') === '')));
    elMarque.value = '';
    syncModelOptions();
    elModele.value = '';
    elTarif.value = '';
    elArr.value = '';
    addressInput.value = '';
    addressFeedback.hidden = true;
    if (searchPin && map) { map.removeLayer(searchPin); searchPin = null; }
    loadVehicles();
  });

  // =========================================================================
  // GÉOLOCALISATION RÉELLE (navigator.geolocation)
  // =========================================================================
  function findNearestVehicle() {
    if (!userPos || !currentVehicles.length) return null;
    let best = null;
    let bestDist = Infinity;
    for (const v of currentVehicles) {
      const d = distanceMeters(userPos.lat, userPos.lon, v.latitude, v.longitude);
      if (d < bestDist) {
        bestDist = d;
        best = v;
      }
    }
    return best ? { vehicle: best, distance: bestDist } : null;
  }

  function updateUserMapMarker(centerNow = false) {
    if (!map || !userPos) return;
    const ll = [userPos.lat, userPos.lon];
    const acc = Math.min(Math.max(userPos.accuracy || 25, 10), 1500);

    if (!userMarker) {
      const uIcon = L.divIcon({
        className: 'rl-marker-wrap',
        html: '<span class="rl-user-dot"></span>',
        iconSize: [18, 18],
        iconAnchor: [9, 9],
        popupAnchor: [0, -12],
      });
      userMarker = L.marker(ll, { icon: uIcon, zIndexOffset: 1000, title: tr('Votre position', 'Your location') })
        .addTo(map)
        .bindPopup(`<div class="rl-popup-body"><h3>${tr('Vous êtes ici', 'You are here')}</h3><p class="rl-popup-addr">${tr('Précision estimée', 'Estimated accuracy')} : ±${Math.round(userPos.accuracy || 20)} m</p></div>`);

      userCircle = L.circle(ll, {
        radius: acc,
        color: '#2563EB',
        weight: 1.2,
        fillColor: '#2563EB',
        fillOpacity: 0.11,
        interactive: false,
      }).addTo(map);
    } else {
      userMarker.setLatLng(ll);
      userCircle.setLatLng(ll).setRadius(acc);
    }

    if (centerNow) {
      const inParis = isInsideParis(userPos.lat, userPos.lon);
      map.setView(ll, inParis ? 15 : 13, { animate: true });
    }
  }

  function refreshGeoNearestBanner() {
    if (!userPos || !geoMsg || !geoBar) return;
    const inParis = isInsideParis(userPos.lat, userPos.lon);
    const nearest = findNearestVehicle();

    if (nearest) {
      btnNearest.hidden = false;
      const distTxt = formatDistance(nearest.distance).short;
      const carTxt = `${nearest.vehicle.marque} ${nearest.vehicle.modele}`;
      if (inParis) {
        geoBar.className = 'rl-geo-bar is-ok';
        geoMsg.textContent = tr(
          `Position détectée dans Paris · Plus proche : ${carTxt} à ${distTxt} (${nearest.vehicle.adresse}).`,
          `Location detected in Paris · Nearest: ${carTxt} ${distTxt} away (${nearest.vehicle.adresse}).`
        );
      } else {
        const distCenter = formatDistance(distanceMeters(userPos.lat, userPos.lon, PARIS_CENTER[0], PARIS_CENTER[1])).short;
        geoBar.className = 'rl-geo-bar is-warn';
        geoMsg.textContent = tr(
          `Position détectée (hors Paris intramuros, à ${distCenter} du centre) · Plus proche à Paris : ${carTxt} (${distTxt}).`,
          `Location detected (outside Paris, ${distCenter} from centre) · Nearest in Paris: ${carTxt} (${distTxt}).`
        );
      }
    } else {
      btnNearest.hidden = true;
      geoBar.className = 'rl-geo-bar is-ok';
      geoMsg.textContent = tr(
        'Position détectée. Aucun véhicule disponible ne correspond aux filtres actuels.',
        'Location detected. No available vehicles match the current filters.'
      );
    }
  }

  function requestGeolocation(forceCenter = false) {
    if (!('geolocation' in navigator)) {
      geoBar.className = 'rl-geo-bar is-warn';
      geoMsg.textContent = tr(
        'La géolocalisation n’est pas prise en charge par votre navigateur.',
        'Geolocation is not supported by your browser.'
      );
      return;
    }

    if (forceCenter && userPos) {
      updateUserMapMarker(true);
      userMarker?.openPopup();
    } else {
      geoBar.className = 'rl-geo-bar';
      geoMsg.textContent = tr(
        'Recherche de votre position réelle…',
        'Detecting your real location…'
      );
    }

    const onSuccess = (pos) => {
      userPos = {
        lat: pos.coords.latitude,
        lon: pos.coords.longitude,
        accuracy: pos.coords.accuracy,
      };
      const inParis = isInsideParis(userPos.lat, userPos.lon);
      // Au premier chargement, on centre automatiquement si l'utilisateur est à Paris
      const shouldCenter = forceCenter || (!hasCenteredOnUserOnce && inParis);
      hasCenteredOnUserOnce = true;
      updateUserMapMarker(shouldCenter);
      refreshGeoNearestBanner();
    };

    const onError = (err) => {
      geoBar.className = 'rl-geo-bar is-warn';
      btnNearest.hidden = true;
      if (err.code === err.PERMISSION_DENIED) {
        geoMsg.textContent = tr(
          'Accès à votre position refusé. Autorisez la géolocalisation dans votre navigateur puis cliquez sur « Ma position ».',
          'Location access denied. Allow location in your browser settings and click “My location”.'
        );
      } else if (err.code === err.TIMEOUT) {
        geoMsg.textContent = tr(
          'Délai de localisation dépassé. Cliquez sur « Ma position » pour réessayer.',
          'Location request timed out. Click “My location” to try again.'
        );
      } else {
        geoMsg.textContent = tr(
          'Position momentanément indisponible. Vous pouvez rechercher une adresse à Paris ci-dessous.',
          'Location currently unavailable. You can search for a Paris address below.'
        );
      }
    };

    navigator.geolocation.getCurrentPosition(onSuccess, onError, {
      enableHighAccuracy: true,
      timeout: 10000,
      maximumAge: 15000,
    });

    if (watchId === null) {
      watchId = navigator.geolocation.watchPosition(
        (pos) => {
          userPos = { lat: pos.coords.latitude, lon: pos.coords.longitude, accuracy: pos.coords.accuracy };
          updateUserMapMarker(false);
          refreshGeoNearestBanner();
        },
        () => {},
        { enableHighAccuracy: false, maximumAge: 30000, timeout: 20000 }
      );
    }
  }

  btnLocate?.addEventListener('click', () => requestGeolocation(true));
  btnLocateMap?.addEventListener('click', () => requestGeolocation(true));
  btnRecenterParis?.addEventListener('click', () => {
    map?.setView(PARIS_CENTER, 12, { animate: true });
  });
  btnNearest?.addEventListener('click', () => {
    const nearest = findNearestVehicle();
    if (!nearest || !map) return;
    const entry = markersById.get(nearest.vehicle.id);
    if (!entry) return;
    map.setView([nearest.vehicle.latitude, nearest.vehicle.longitude], 16, { animate: true });
    entry.marker.openPopup();
  });

  // Recherche d'adresse réelle via IGN Géoplateforme
  addressForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const q = addressInput.value.trim();
    addressFeedback.hidden = true;
    if (!q || !map) return;
    try {
      const url = 'https://data.geopf.fr/geocodage/search?' + new URLSearchParams({
        q, limit: '5', lat: String(PARIS_CENTER[0]), lon: String(PARIS_CENTER[1]),
      });
      const res = await fetch(url);
      const data = await res.json();
      const hit = (data.features || []).find((f) => f.geometry?.type === 'Point');
      if (!hit) {
        addressFeedback.textContent = tr('Adresse introuvable. Précisez votre recherche à Paris.', 'Address not found. Refine your Paris search.');
        addressFeedback.hidden = false;
        return;
      }
      const [lon, lat] = hit.geometry.coordinates;
      const label = hit.properties?.label || q;
      if (searchPin) map.removeLayer(searchPin);
      searchPin = L.circleMarker([lat, lon], {
        radius: 7, color: '#173B35', fillColor: '#B7791F', fillOpacity: 0.9, weight: 2,
      }).addTo(map).bindPopup(`<div class="rl-popup-body"><strong>${esc(label)}</strong></div>`).openPopup();

      map.setView([lat, lon], 15, { animate: true });
      if (!isInsideParis(lat, lon)) {
        addressFeedback.textContent = tr(
          'Attention : cette adresse est en dehors de Paris intramuros (zone de service RoueLibre).',
          'Note: this address is outside Paris intramuros (RoueLibre service area).'
        );
        addressFeedback.hidden = false;
      }
    } catch {
      addressFeedback.textContent = tr('Recherche d’adresse momentanément indisponible.', 'Address search temporarily unavailable.');
      addressFeedback.hidden = false;
    }
  });

  // Démarrage : charger les 97 véhicules disponibles depuis MySQL + lancer la géolocalisation
  loadVehicles();
  requestGeolocation(false);
})();
