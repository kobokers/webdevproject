(function () {
  'use strict';

  // ---- Flavor profile picker: highlight a choice and update the link below it ----
  var options = document.querySelectorAll('.home-flavor-card');
  var prompt = document.getElementById('flavorPrompt');

  options.forEach(function (option) {
    option.addEventListener('click', function () {
      options.forEach(function (other) {
        other.classList.remove('is-active');
        other.setAttribute('aria-checked', 'false');
      });
      option.classList.add('is-active');
      option.setAttribute('aria-checked', 'true');

      if (prompt) {
        var link = document.createElement('a');
        link.href = option.getAttribute('data-href') || 'deals.php';
        link.textContent = 'Shop ' + (option.getAttribute('data-label') || '').toLowerCase() + ' coffees \u2192';
        prompt.replaceChildren(link);
      }
    });
  });

  // ---- Reviews carousel: show one page of reviews at a time ----
  var pages = document.querySelectorAll('[data-review-page]');
  var dots = document.querySelectorAll('#reviewDots .home-dot');
  var prev = document.getElementById('reviewPrev');
  var next = document.getElementById('reviewNext');
  var current = 0;

  function show(index) {
    if (!pages.length) { return; }
    current = (index + pages.length) % pages.length;
    pages.forEach(function (page, i) { page.hidden = i !== current; });
    dots.forEach(function (dot, i) { dot.classList.toggle('is-active', i === current); });
  }

  if (prev) { prev.addEventListener('click', function () { show(current - 1); }); }
  if (next) { next.addEventListener('click', function () { show(current + 1); }); }
  dots.forEach(function (dot, i) {
    dot.addEventListener('click', function () { show(i); });
  });
})();