// Small behaviours shared by all pages
document.addEventListener('click', function (ev) {
  var copy = ev.target.closest('[data-copy]');
  if (copy) {
    var el = document.querySelector(copy.dataset.copy);
    var text = el ? (el.value !== undefined ? el.value : el.textContent) : copy.dataset.copy;
    navigator.clipboard.writeText(text.trim()).then(function () {
      var old = copy.textContent; copy.textContent = 'Copied';
      setTimeout(function () { copy.textContent = old; }, 1200);
    });
  }
  var toggle = ev.target.closest('[data-toggle]');
  if (toggle) document.querySelector(toggle.dataset.toggle).classList.toggle('hidden');
  var reveal = ev.target.closest('[data-reveal]');
  if (reveal) { var f = document.querySelector(reveal.dataset.reveal); f.type = f.type === 'password' ? 'text' : 'password'; }
});
document.addEventListener('submit', function (ev) {
  var msg = ev.target.dataset.confirm || (ev.submitter && ev.submitter.dataset.confirm);
  if (msg && !window.confirm(msg)) ev.preventDefault();
});
// client-side filtering: <input data-filter="#list"> hides [data-row] that do not match
document.addEventListener('input', function (ev) {
  var target = ev.target.dataset.filter;
  if (!target) return;
  var needle = ev.target.value.toLowerCase();
  document.querySelectorAll(target + ' [data-row]').forEach(function (r) {
    r.classList.toggle('hidden', r.textContent.toLowerCase().indexOf(needle) === -1);
  });
});

// the mobile menu button: keep its state honest and close the menu once a link is chosen
document.addEventListener('click', function (ev) {
  var menu = document.getElementById('site-menu');
  if (!menu) return;
  if (ev.target.closest('#site-menu a')) menu.classList.add('hidden');
  var button = document.querySelector('[aria-controls="site-menu"]');
  if (button) button.setAttribute('aria-expanded', String(!menu.classList.contains('hidden')));
});

// Multi-step forms. Without JavaScript every step stays visible and the form still works.
document.querySelectorAll('form[data-steps]').forEach(function (form) {
  var steps = form.querySelectorAll('[data-step]');
  var nav = form.querySelector('[data-step-nav]');
  var current = Number(form.dataset.steps) - 1;
  function show(i) {
    current = i;
    steps.forEach(function (s, n) { s.hidden = n !== i; });
    nav.querySelectorAll('li').forEach(function (li, n) {
      li.classList.toggle('border-brand-700', n <= i);
      li.classList.toggle('text-brand-700', n <= i);
      li.classList.toggle('border-slate-200', n > i);
      li.classList.toggle('text-slate-400', n > i);
    });
  }
  function next() {
    var fields = steps[current].querySelectorAll('input, select');
    for (var n = 0; n < fields.length; n++) if (!fields[n].reportValidity()) return;
    show(current + 1);
    steps[current].querySelector('input, select').focus();
  }
  nav.classList.remove('hidden');
  nav.classList.add('grid');
  form.querySelectorAll('[data-step-next], [data-step-back]').forEach(function (b) { b.hidden = false; });
  form.addEventListener('click', function (ev) {
    if (ev.target.closest('[data-step-next]')) next();
    if (ev.target.closest('[data-step-back]')) show(current - 1);
  });
  // Enter on an early step moves on instead of submitting
  form.addEventListener('keydown', function (ev) {
    if (ev.key === 'Enter' && current < steps.length - 1 && ev.target.tagName === 'INPUT') { ev.preventDefault(); next(); }
  });
  show(current);
});
// Apply a search box that arrives already filled in, for example from the admin top bar.
document.querySelectorAll('[data-filter]').forEach(function (i) { if (i.value) i.dispatchEvent(new Event('input', { bubbles: true })); });

// Pop-up forms: <button data-dialog="#id"> opens a <dialog>; [data-close] or a click outside closes it.
document.addEventListener('click', function (ev) {
  var open = ev.target.closest('[data-dialog]');
  if (open) document.querySelector(open.dataset.dialog).showModal();
  if (ev.target.closest('[data-close]') || ev.target.nodeName === 'DIALOG') ev.target.closest('dialog').close();
});

// open pop-ups the page asks for, and copy a chosen common reason into its box
document.querySelectorAll('dialog[data-open]').forEach(function (d) { d.showModal(); });
document.addEventListener('change', function (ev) {
  if (ev.target.dataset.fill && ev.target.value) document.querySelector(ev.target.dataset.fill).value = ev.target.value;
});
// three-dot menus sit next to their button and close on scroll
document.addEventListener('beforetoggle', function (ev) {
  var menu = ev.target;
  if (!menu.classList || !menu.classList.contains('row-menu') || ev.newState !== 'open') return;
  var box = document.querySelector('[popovertarget="' + menu.id + '"]').getBoundingClientRect();
  var up = box.bottom + 260 > window.innerHeight;
  menu.style.right = (document.documentElement.clientWidth - box.right) + 'px';
  menu.style.top = up ? 'auto' : (box.bottom + 4) + 'px';
  menu.style.bottom = up ? (window.innerHeight - box.top + 4) + 'px' : 'auto';
}, true);
window.addEventListener('scroll', function () {
  document.querySelectorAll('.row-menu:popover-open').forEach(function (m) { m.hidePopover(); });
}, true);
