/* Questionnaire and Preferences page: cuisine limit, diet warning, and the step-by-step wizard. */
(function () {
  'use strict';

  var form = document.querySelector('form[data-max-cuisines]');
  if (!form) { return; }

  /* ---------- At most N cuisines ---------- */
  var max = parseInt(form.getAttribute('data-max-cuisines'), 10) || 5;
  var boxes = Array.prototype.slice.call(form.querySelectorAll('input[name="cuisines[]"]'));
  var counter = document.getElementById('cuisine-count');

  function updateCuisines() {
    var chosen = boxes.filter(function (b) { return b.checked; }).length;
    boxes.forEach(function (b) { b.disabled = !b.checked && chosen >= max; });
    if (counter) { counter.textContent = chosen + ' of ' + max + ' chosen'; }
  }
  boxes.forEach(function (b) { b.addEventListener('change', updateCuisines); });
  updateCuisines();

  /* ---------- Warn when vegetarian and a halal option are both chosen ---------- */
  var veg = document.getElementById('vegetarian');
  var warning = document.getElementById('diet-warning');
  var levels = Array.prototype.slice.call(form.querySelectorAll('input[name="halal_level"]'));

  function updateDiet() {
    if (!veg || !warning) { return; }
    var level = 'any';
    levels.forEach(function (r) { if (r.checked) { level = r.value; } });
    warning.hidden = !(veg.checked && level !== 'any');
  }
  if (veg) { veg.addEventListener('change', updateDiet); }
  levels.forEach(function (r) { r.addEventListener('change', updateDiet); });
  updateDiet();

  /* ---------- Step-by-step wizard (only on the first-time questionnaire) ---------- */
  if (!form.hasAttribute('data-wizard') || form.hasAttribute('data-show-all')) { return; }

  var steps = Array.prototype.slice.call(form.querySelectorAll('.wizard-step'));
  var back = document.getElementById('wizard-back');
  var next = document.getElementById('wizard-next');
  var finish = document.getElementById('wizard-finish');
  var bar = document.getElementById('wizard-progress-bar');
  var label = document.getElementById('wizard-step-label');
  var progress = document.getElementById('wizard-progress');
  if (steps.length < 2 || !back || !next || !finish) { return; }

  form.classList.add('wizard-on');
  var current = 0;

  function show(index, moveFocus) {
    current = Math.max(0, Math.min(steps.length - 1, index));
    steps.forEach(function (s, n) { s.hidden = n !== current; });
    back.hidden = current === 0;
    next.hidden = current === steps.length - 1;
    finish.hidden = current !== steps.length - 1;
    if (label) { label.textContent = 'Step ' + (current + 1) + ' of ' + steps.length; }
    if (bar) { bar.style.width = ((current + 1) / steps.length * 100) + '%'; }
    if (progress) { progress.setAttribute('aria-valuenow', String(current + 1)); }
    if (moveFocus) {
      var heading = steps[current].querySelector('h2');
      if (heading) { heading.focus(); }
      window.scrollTo(0, 0);
    }
  }

  back.addEventListener('click', function () { show(current - 1, true); });
  next.addEventListener('click', function () { show(current + 1, true); });

  // Pressing Enter inside the form should go to the next step, not submit half-finished answers
  form.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.tagName !== 'BUTTON' && e.target.tagName !== 'TEXTAREA') {
      e.preventDefault();
      if (current < steps.length - 1) { show(current + 1, true); }
    }
  });

  show(0, false);
})();