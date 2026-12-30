/* FoodieFind PWA enhancements. Kept dependency-free and separate from page behavior. */
(function () {
  'use strict';

  var stack = document.getElementById('toast-stack');
  function notify(message, kind) {
    if (window.FoodieFind && typeof window.FoodieFind.toast === 'function') {
      window.FoodieFind.toast(message, kind || 'info');
    }
  }

  function updateConnectionStatus() {
    document.querySelectorAll('#connection-status').forEach(function (status) {
      var online = navigator.onLine;
      status.classList.toggle('is-offline', !online);
      status.replaceChildren();
      var icon = document.createElement('i');
      icon.className = online ? 'bi bi-wifi' : 'bi bi-wifi-off';
      icon.setAttribute('aria-hidden', 'true');
      var text = document.createElement('span');
      text.textContent = online ? 'Online' : 'Offline';
      status.appendChild(icon);
      status.appendChild(text);
    });
  }
  window.addEventListener('online', function () {
    updateConnectionStatus();
    notify('Connection restored. Fresh recommendations are available again.', 'success');
  });
  window.addEventListener('offline', function () {
    updateConnectionStatus();
    notify('You are offline. Your saved places are still available.', 'info');
  });
  updateConnectionStatus();

  /* Restaurant snapshots are opt-in and contain no account or authentication data. */
  var DB_NAME = 'foodiefind-offline';
  var STORE_NAME = 'places';
  function openDb() {
    return new Promise(function (resolve, reject) {
      if (!window.indexedDB) { reject(new Error('Offline storage is unavailable.')); return; }
      var request = indexedDB.open(DB_NAME, 1);
      request.onupgradeneeded = function () {
        if (!request.result.objectStoreNames.contains(STORE_NAME)) {
          request.result.createObjectStore(STORE_NAME, { keyPath: 'id' });
        }
      };
      request.onsuccess = function () { resolve(request.result); };
      request.onerror = function () { reject(request.error || new Error('Could not open offline storage.')); };
    });
  }
  function storeRequest(mode, action) {
    return openDb().then(function (db) {
      return new Promise(function (resolve, reject) {
        var transaction = db.transaction(STORE_NAME, mode);
        var request = action(transaction.objectStore(STORE_NAME));
        transaction.oncomplete = function () { db.close(); resolve(request && request.result); };
        transaction.onerror = function () { db.close(); reject(transaction.error); };
        transaction.onabort = function () { db.close(); reject(transaction.error); };
      });
    });
  }
  function allPlaces() {
    return storeRequest('readonly', function (store) { return store.getAll(); });
  }
  function removePlace(id) {
    return storeRequest('readwrite', function (store) { return store.delete(Number(id)); });
  }
  function updateCount(places) {
    document.querySelectorAll('#offline-save-count').forEach(function (badge) {
      badge.textContent = String(places.length);
      badge.setAttribute('aria-label', places.length + ' places saved offline');
    });
  }
  function setSaveState(button, saved) {
    button.setAttribute('aria-pressed', saved ? 'true' : 'false');
    button.classList.toggle('is-offline-saved', saved);
    button.innerHTML = saved
      ? '<i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Saved offline'
      : '<i class="bi bi-download me-1" aria-hidden="true"></i>Save offline';
  }
  function syncSaveButtons() {
    var buttons = Array.prototype.slice.call(document.querySelectorAll('[data-offline-save]'));
    if (!buttons.length) { return; }
    allPlaces().then(function (places) {
      updateCount(places);
      var ids = new Set(places.map(function (place) { return Number(place.id); }));
      buttons.forEach(function (button) { setSaveState(button, ids.has(Number(button.dataset.offlineId))); });
    }).catch(function () {
      buttons.forEach(function (button) {
        button.disabled = true;
        button.title = 'Offline storage is unavailable in this browser.';
      });
    });
  }
  function readRecord(button) {
    var id = Number(button.dataset.offlineId);
    if (!Number.isInteger(id) || id < 1) { throw new Error('This place cannot be saved offline.'); }
    var menu = [];
    try { menu = JSON.parse(button.dataset.offlineMenu || '[]'); } catch (e) { menu = []; }
    return {
      id: id,
      name: button.dataset.offlineName || 'Restaurant',
      cuisine: button.dataset.offlineCuisine || '',
      city: button.dataset.offlineCity || '',
      state: button.dataset.offlineState || '',
      priceRange: button.dataset.offlinePriceRange || '',
      avgPrice: button.dataset.offlineAvgPrice || '',
      halalStatus: button.dataset.offlineHalal || 'unknown',
      reason: button.dataset.offlineReason || '',
      menu: Array.isArray(menu) ? menu : [],
      url: button.dataset.offlineUrl || '/',
      savedAt: Date.now()
    };
  }
  document.addEventListener('click', function (event) {
    var button = event.target.closest ? event.target.closest('[data-offline-save]') : null;
    if (!button) { return; }
    event.preventDefault();
    button.disabled = true;
    var id = Number(button.dataset.offlineId);
    allPlaces().then(function (places) {
      if (places.some(function (place) { return Number(place.id) === id; })) {
        return removePlace(id);
      }
      return storeRequest('readwrite', function (store) { return store.put(readRecord(button)); });
    }).then(function () {
      return allPlaces();
    }).then(function (places) {
      updateCount(places);
      renderOfflineList(places);
      syncSaveButtons();
      notify(places.some(function (place) { return Number(place.id) === id; })
        ? 'Restaurant details saved on this device.'
        : 'Offline save removed.', 'success');
    }).catch(function () {
      notify('We could not update your offline saves. Check device storage and try again.', 'danger');
    }).finally(function () { button.disabled = false; });
  });

  function renderOfflineList(places) {
    var list = document.querySelector('[data-offline-list]');
    if (!list) { return; }
    list.replaceChildren();
    if (!places.length) {
      var empty = document.createElement('div');
      empty.className = 'empty-state';
      var title = document.createElement('h2');
      title.className = 'h5';
      title.textContent = 'No offline saves yet';
      var note = document.createElement('p');
      note.className = 'text-muted mb-0';
      note.textContent = 'While online, save a restaurant from its details or recommendation card to keep a copy here.';
      empty.appendChild(title);
      empty.appendChild(note);
      list.appendChild(empty);
      return;
    }
    places.sort(function (a, b) { return Number(b.savedAt) - Number(a.savedAt); });
    places.forEach(function (place) {
      var card = document.createElement('article');
      card.className = 'offline-save-card';
      var title = document.createElement('h2');
      title.className = 'h5 mb-1';
      title.textContent = place.name;
      var metadata = document.createElement('p');
      metadata.className = 'small text-muted mb-2';
      metadata.textContent = [
        place.cuisine,
        [place.city, place.state].filter(Boolean).join(', '),
        place.avgPrice ? 'About RM' + place.avgPrice : 'Price unavailable',
        place.halalStatus === 'halal_certified' ? 'Halal-certified' : 'Halal status not verified'
      ].filter(Boolean).join(' · ');
      var freshness = document.createElement('p');
      freshness.className = 'small mb-3';
      freshness.textContent = 'Saved on this device ' + new Date(place.savedAt).toLocaleString() + '. Details may be out of date.';
      card.appendChild(title);
      card.appendChild(metadata);
      if (place.reason) {
        var reason = document.createElement('p');
        reason.className = 'mb-2';
        reason.textContent = place.reason;
        card.appendChild(reason);
      }
      if (Array.isArray(place.menu) && place.menu.length) {
        var dishes = document.createElement('p');
        dishes.className = 'small mb-2';
        dishes.textContent = 'Saved dishes: ' + place.menu.map(function (item) {
          return item.name + (item.price ? ' (RM' + item.price + ')' : '');
        }).join(', ');
        card.appendChild(dishes);
      }
      card.appendChild(freshness);
      var actions = document.createElement('div');
      actions.className = 'd-flex gap-2';
      var details = document.createElement('a');
      details.className = 'btn btn-outline-primary btn-sm';
      details.href = place.url;
      details.textContent = 'Open details when online';
      var remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'btn btn-outline-secondary btn-sm';
      remove.textContent = 'Remove offline save';
      remove.addEventListener('click', function () {
        removePlace(place.id).then(allPlaces).then(function (remaining) {
          updateCount(remaining);
          renderOfflineList(remaining);
          syncSaveButtons();
        });
      });
      actions.appendChild(details);
      actions.appendChild(remove);
      card.appendChild(actions);
      list.appendChild(card);
    });
  }
  allPlaces().then(function (places) {
    updateCount(places);
    renderOfflineList(places);
  }).catch(function () {
    var list = document.querySelector('[data-offline-list]');
    if (list) { list.textContent = 'Offline storage is unavailable in this browser.'; }
  });
  syncSaveButtons();
  if (window.MutationObserver && document.body) {
    new MutationObserver(function (changes) {
      if (changes.some(function (change) { return change.addedNodes.length > 0; })) { syncSaveButtons(); }
    }).observe(document.body, { childList: true, subtree: true });
  }

  /* Install button, supported-browser prompt, and platform guidance. */
  var installPrompt = null;
  var installBanner = document.getElementById('pwa-install-banner');
  var installHelp = document.getElementById('pwa-install-help');
  var installButtons = document.querySelectorAll('[data-pwa-install]');
  var DISMISS_KEY = 'foodiefind-install-dismissed-at';
  function installed() {
    return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  }
  function dismissedRecently() {
    try { return Date.now() - Number(localStorage.getItem(DISMISS_KEY) || 0) < 30 * 86400000; }
    catch (e) { return false; }
  }
  function showInstallGuide() {
    if (!installHelp) { return; }
    var ua = navigator.userAgent || '';
    if (/iPad|iPhone|iPod/.test(ua)) {
      installHelp.textContent = 'On iPhone or iPad, open FoodieFind in Safari, tap Share, then choose “Add to Home Screen”.';
    } else if (/Android/.test(ua)) {
      installHelp.textContent = 'Open your browser menu and choose “Install app” or “Add to Home screen”.';
    } else {
      installHelp.textContent = 'Use the install icon in your browser address bar, or choose “Install FoodieFind” from the browser menu.';
    }
    installHelp.hidden = false;
  }
  installButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      if (!installPrompt) { showInstallGuide(); return; }
      installPrompt.prompt();
      installPrompt.userChoice.finally(function () {
        installPrompt = null;
        if (installBanner) { installBanner.hidden = true; }
      });
    });
  });
  document.querySelectorAll('[data-pwa-dismiss]').forEach(function (button) {
    button.addEventListener('click', function () {
      try { localStorage.setItem(DISMISS_KEY, String(Date.now())); } catch (e) { /* storage may be disabled */ }
      if (installBanner) { installBanner.hidden = true; }
    });
  });
  function updateInstallState() {
    if (!installed()) { return; }
    installButtons.forEach(function (button) {
      button.disabled = true;
      button.innerHTML = '<i class="bi bi-check-circle me-1" aria-hidden="true"></i>Installed';
    });
    if (installBanner) { installBanner.hidden = true; }
    if (installHelp) { installHelp.hidden = true; }
  }
  window.addEventListener('beforeinstallprompt', function (event) {
    event.preventDefault();
    installPrompt = event;
    if (installBanner && !installed() && !dismissedRecently()) { installBanner.hidden = false; }
  });
  window.addEventListener('appinstalled', function () {
    installPrompt = null;
    updateInstallState();
    notify('FoodieFind is installed and ready.', 'success');
  });
  installButtons.forEach(function (button) { button.hidden = false; });
  updateInstallState();

  /* Cache updates are applied only after the user chooses to refresh. */
  if ('serviceWorker' in navigator && window.isSecureContext) {
    var hadController = !!navigator.serviceWorker.controller;
    navigator.serviceWorker.addEventListener('controllerchange', function () {
      if (hadController) { window.location.reload(); }
      hadController = true;
    });
    navigator.serviceWorker.register('/service-worker.js', { scope: '/' }).then(function (registration) {
      var updateBanner = document.getElementById('pwa-update-banner');
      function showUpdate() {
        if (updateBanner && registration.waiting && navigator.serviceWorker.controller) {
          updateBanner.hidden = false;
        }
      }
      showUpdate();
      registration.addEventListener('updatefound', function () {
        var worker = registration.installing;
        if (!worker) { return; }
        worker.addEventListener('statechange', function () {
          if (worker.state === 'installed') { showUpdate(); }
        });
      });
      document.querySelectorAll('[data-pwa-update]').forEach(function (button) {
        button.addEventListener('click', function () {
          if (!registration.waiting) { return; }
          button.disabled = true;
          registration.waiting.postMessage({ type: 'SKIP_WAITING' });
        });
      });
      window.addEventListener('online', function () { registration.update().catch(function () {}); });
    }).catch(function () {
      // Non-secure origins and unsupported browsers can continue using the web app.
    });
  }
})();
