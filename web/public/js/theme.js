/* FoodieFind appearance preference: light, dark, or the device setting. */
(function () {
  'use strict';

  var storageKey = 'foodiefind-theme';
  var modes = ['light', 'dark', 'system'];
  var root = document.documentElement;
  var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

  function readPreference() {
    var preference = root.dataset.themePreference || 'system';
    try {
      var saved = localStorage.getItem(storageKey);
      if (modes.indexOf(saved) !== -1) { preference = saved; }
    } catch (error) { /* storage may be unavailable */ }
    return modes.indexOf(preference) !== -1 ? preference : 'system';
  }

  function applyTheme(preference, persist) {
    if (modes.indexOf(preference) === -1) { preference = 'system'; }
    var dark = preference === 'dark' || (preference === 'system' && media && media.matches);
    root.dataset.themePreference = preference;
    root.dataset.theme = dark ? 'dark' : 'light';
    root.style.colorScheme = dark ? 'dark' : 'light';

    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) { meta.content = dark ? '#171c1a' : '#f7f6f1'; }

    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
      var next = modes[(modes.indexOf(preference) + 1) % modes.length];
      var currentLabel = preference.charAt(0).toUpperCase() + preference.slice(1);
      var nextLabel = next.charAt(0).toUpperCase() + next.slice(1);
      button.setAttribute('aria-label', 'Theme: ' + currentLabel + '. Switch to ' + next + ' mode');
      button.setAttribute('title', 'Theme: ' + currentLabel);
      button.setAttribute('aria-pressed', String(preference === 'dark'));
    });
    document.querySelectorAll('[data-theme-select]').forEach(function (select) {
      select.value = preference;
    });

    if (persist) {
      try { localStorage.setItem(storageKey, preference); } catch (error) { /* theme still works for this page */ }
    }
  }

  applyTheme(readPreference(), false);

  document.addEventListener('click', function (event) {
    var button = event.target.closest ? event.target.closest('[data-theme-toggle]') : null;
    if (!button) { return; }
    var current = root.dataset.themePreference || 'system';
    applyTheme(modes[(modes.indexOf(current) + 1) % modes.length], true);
  });

  document.addEventListener('change', function (event) {
    if (event.target.matches && event.target.matches('[data-theme-select]')) {
      applyTheme(event.target.value, true);
    }
  });

  if (media) {
    var onSystemChange = function () {
      if ((root.dataset.themePreference || 'system') === 'system') { applyTheme('system', false); }
    };
    if (media.addEventListener) { media.addEventListener('change', onSystemChange); }
    else if (media.addListener) { media.addListener(onSystemChange); }
  }

  window.addEventListener('storage', function (event) {
    if (event.key === storageKey) { applyTheme(event.newValue || 'system', false); }
  });
})();

/* Hide the navigation bars while scrolling down */
(function () {
  var last = window.scrollY;
  window.addEventListener('scroll', function () {
    var y = window.scrollY;
    if (Math.abs(y - last) < 8) return;
    document.body.classList.toggle('nav-hidden', y > last && y > 80);
    last = y;
  }, { passive: true });
})();
