// Business website: mobile menu and the booking pop-up.
(function () {
  var modal = document.getElementById('bookmodal');
  var frame = modal.querySelector('iframe');
  var base = document.body.dataset.widget;

  function open(service) {
    frame.src = base + (service ? '&service=' + encodeURIComponent(service) : '');
    modal.showModal();
  }
  document.addEventListener('click', function (ev) {
    var book = ev.target.closest('[data-book]');
    if (book) open(book.dataset.book);
    if (ev.target.closest('[data-menu]')) document.querySelector('header nav').classList.toggle('open');
  });
  if (document.body.dataset.deep) open(document.body.dataset.deep);

  // tabs
  document.addEventListener('click', function (ev) {
    var tab = ev.target.closest('[role=tab]');
    if (!tab) return;
    var set = tab.closest('.tabset');
    set.querySelectorAll('[role=tab]').forEach(function (t) { t.setAttribute('aria-selected', t === tab ? 'true' : 'false'); });
    set.querySelectorAll('[role=tabpanel]').forEach(function (p) { p.hidden = p.id !== tab.getAttribute('aria-controls'); });
  });

  // entrance animations and counting numbers, when they come into view
  if (!('IntersectionObserver' in window)) return document.querySelectorAll('.anim').forEach(function (e) { e.classList.add('in-view'); });
  var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var seen = new IntersectionObserver(function (entries) {
    entries.forEach(function (x) {
      if (!x.isIntersecting) return;
      seen.unobserve(x.target);
      x.target.classList.add('in-view');
      var end = parseFloat(x.target.dataset.count);
      if (still || !end) return;
      var from = performance.now();
      (function step(now) {
        var t = Math.min(1, (now - from) / 1200);
        x.target.textContent = t === 1 ? x.target.dataset.count : Math.round(end * t);
        if (t < 1) requestAnimationFrame(step);
      })(from);
    });
  }, { threshold: 0.15 });
  document.querySelectorAll('.anim,[data-count]').forEach(function (e) { seen.observe(e); });
})();
