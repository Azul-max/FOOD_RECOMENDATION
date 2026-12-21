/* FoodieFind: small, dependency-free helpers (toasts and button loading states). */
(function () {
  'use strict';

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

  // Coming back with the Back button: undo any spinner left on the page
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) { return; }
    document.querySelectorAll('.btn.is-loading').forEach(function (b) {
      b.classList.remove('is-loading'); b.removeAttribute('aria-busy'); b.disabled = false;
    });
  });
})();