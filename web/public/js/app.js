/* FoodieFind: small, dependency-free helpers.
   Splash screen, toasts, button loading states, the slow-navigation bar, and background-loaded sections. */
(function () {
  'use strict';

  var root = document.documentElement;

  /* ---------- Splash screen: once per browser session, never for long ---------- */
  var splash = document.getElementById('splash');
  if (splash) {
    var hidden = false;
    var hideSplash = function () {
      if (hidden) { return; }
      hidden = true;
      var wait = Math.max(0, 650 - performance.now());         // show it for at least ~0.65 s in total
      setTimeout(function () {
        splash.classList.add('is-hiding');
        setTimeout(function () {
          if (splash.parentNode) { splash.parentNode.removeChild(splash); }
          root.classList.remove('show-splash');
        }, 260);
        try { sessionStorage.setItem('ff-splash', '1'); } catch (e) { /* private mode: fine */ }
      }, wait);
    };
    if (!root.classList.contains('show-splash')) {
      if (splash.parentNode) { splash.parentNode.removeChild(splash); }   // already shown this session
    } else if (document.readyState === 'complete') {
      hideSplash();
    } else {
      window.addEventListener('load', hideSplash);
      setTimeout(hideSplash, 1200);                             // never wait longer than this
    }
  }

  /* ---------- Toasts ---------- */
  var stack = document.getElementById('toast-stack');
  var ICONS = { success: 'bi-check-circle-fill', danger: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };

  function showToast(text, type) {
    if (!stack || !text) { return; }
    type = ICONS[type] ? type : 'info';
    var el = document.createElement('div');
    el.className = 'app-toast app-toast--' + type;
    el.setAttribute('role', type === 'danger' ? 'alert' : 'status');

    var icon = document.createElement('i');
    icon.className = 'bi ' + ICONS[type];
    icon.setAttribute('aria-hidden', 'true');
    var message = document.createElement('span');
    message.textContent = text;                    // text only, never HTML
    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'app-toast__close';
    close.setAttribute('aria-label', 'Dismiss message');
    close.innerHTML = '&times;';

    function dismiss() {
      if (el.classList.contains('is-leaving')) { return; }
      el.classList.add('is-leaving');
      setTimeout(function () { el.remove(); }, 200);
    }
    close.addEventListener('click', dismiss);
    el.appendChild(icon); el.appendChild(message); el.appendChild(close);
    stack.appendChild(el);
    setTimeout(dismiss, 4500);
  }
  window.FoodieFind = { toast: showToast };

  if (stack && stack.dataset.flash) {
    try {
      JSON.parse(stack.dataset.flash).forEach(function (f) { showToast(f.text, f.type); });
    } catch (e) { /* ignore a broken message */ }
  }

  /* ---------- Buttons: show a spinner and block double submits ---------- */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || !form || !form.method || form.method.toLowerCase() === 'get' ||
        form.hasAttribute('data-no-loading')) { return; }
    var btn = e.submitter || form.querySelector('button[type="submit"]');
    if (!btn || btn.classList.contains('is-loading')) { return; }
    setTimeout(function () {                       // after the browser has built the form data
      btn.classList.add('is-loading');
      btn.setAttribute('aria-busy', 'true');
      btn.disabled = true;
    }, 0);
  });

  /* ---------- A thin bar at the top, only when a page takes a while to open ---------- */
  var bar = document.getElementById('nav-progress');
  var barTimer = null;
  function startBar() {
    if (!bar) { return; }
    clearTimeout(barTimer);
    barTimer = setTimeout(function () { bar.classList.add('is-active'); }, 250);
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[href]') : null;
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ||
        a.target === '_blank' || a.hasAttribute('download')) { return; }
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(href)) { return; }
    var url;
    try { url = new URL(a.href, window.location.href); } catch (err) { return; }
    if (url.origin !== window.location.origin) { return; }
    startBar();
  });
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!e.defaultPrevented && form && !form.hasAttribute('data-no-loading')) { startBar(); }
  });

  // Coming back with the Back button: undo any spinner and bar left on the page
  window.addEventListener('pageshow', function (e) {
    clearTimeout(barTimer);
    if (bar) { bar.classList.remove('is-active'); }
    if (!e.persisted) { return; }
    document.querySelectorAll('.btn.is-loading').forEach(function (b) {
      b.classList.remove('is-loading'); b.removeAttribute('aria-busy'); b.disabled = false;
    });
  });

  /* ---------- Sections that load in the background (with skeleton cards until they arrive) ---------- */
  function rise(box) {                              // cards fade up one after another (first 10 only)
    var items = box.querySelectorAll('[data-rise]');
    for (var i = 0; i < items.length && i < 10; i++) {
      items[i].style.setProperty('--i', String(i));
      items[i].classList.add('rise');
    }
  }

  function showRetry(box) {
    box.removeAttribute('aria-busy');
    box.innerHTML = '';
    var wrap = document.createElement('div');
    wrap.className = 'alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2';
    wrap.setAttribute('role', 'alert');
    var msg = document.createElement('span');
    msg.textContent = 'We could not load this right now.';
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-sm btn-outline-dark';
    btn.textContent = 'Try again';
    btn.addEventListener('click', function () { load(box, true); });
    wrap.appendChild(msg); wrap.appendChild(btn);
    box.appendChild(wrap);
  }

  function load(box, restoreSkeleton) {
    var url = box.getAttribute('data-fragment-src');
    if (!url || typeof fetch !== 'function') { return; }
    if (restoreSkeleton && box._skeleton !== undefined) { box.innerHTML = box._skeleton; }
    box.setAttribute('aria-busy', 'true');
    fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' } })
      .then(function (res) {
        if (res.redirected) { window.location.href = res.url; return null; }   // logged out, or questionnaire not done
        if (!res.ok) { throw new Error('HTTP ' + res.status); }
        return res.text();
      })
      .then(function (html) {
        if (html === null) { return; }
        box.innerHTML = html;
        box.removeAttribute('aria-busy');
        rise(box);
      })
      .catch(function () { showRetry(box); });
  }

  document.querySelectorAll('[data-fragment-src]').forEach(function (box) {
    box._skeleton = box.innerHTML;
    load(box, false);
  });
})();