// The editable page inside the website editor: click words to change them, pictures to replace them.
(function () {
  var ed = window.parent !== window && window.parent.bookieEditor;
  if (!ed) return;

  var secOf = function (el) { var s = el.closest('[data-sec]'); return s ? +s.dataset.sec : null; };

  /* words */
  // the words as typed: innerText would hand back capitals where the template only displays them so
  function read(node) {
    var out = '';
    node.childNodes.forEach(function (n) {
      if (n.nodeType === 3) out += n.nodeValue;
      else if (n.nodeName === 'BR') out += '\n';
      else out += (/^(DIV|P)$/.test(n.nodeName) && out ? '\n' : '') + read(n);
    });
    return out;
  }
  document.querySelectorAll('[data-edit],[data-part],[data-page],[data-setting]').forEach(function (el) {
    el.setAttribute('contenteditable', 'plaintext-only');
    if (el.contentEditable !== 'plaintext-only') el.setAttribute('contenteditable', 'true');
    el.spellcheck = true;
    var before;
    el.addEventListener('focus', function () { before = read(el); });
    el.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape') { el.textContent = before; el.blur(); }
      if (ev.key === 'Enter' && !el.matches('.intro,.lead,[data-multi]')) { ev.preventDefault(); el.blur(); }
    });
    el.addEventListener('blur', function () {
      var value = read(el).trim();
      if (read(el) === before) return;
      if (el.dataset.page) return ed.pageTitle(value);
      if (el.dataset.setting) return ed.setting(el.dataset.setting, value);
      if (el.dataset.edit) return ed.field(secOf(el), el.dataset.edit, value);
      // a list of points or questions is saved as "A | B" lines
      var sec = el.closest('[data-sec]');
      ed.field(secOf(el), 'items', lines(sec).join('\n'));
    });
  });
  function lines(sec) {
    return Array.from(sec.querySelectorAll('[data-item]')).map(function (item) {
      var part = function (n) { return read(item.querySelector('[data-part="' + n + '"]')).replace(/[\n|]+/g, ' ').trim(); };
      return part(0) + ' | ' + part(1);
    });
  }

  /* pictures */
  function changePhoto(sec, key, k, img) {
    ed.pickPhoto(sec, key, k, function (url) {
      var target = img || document.querySelector('[data-sec="' + sec + '"] [data-img="' + key + '"]');
      if (target && url) target.src = url;
      else ed.reload();
    });
  }

  /* the bar that follows the section under the pointer */
  var bar = document.createElement('div');
  bar.className = 'ed-bar';
  bar.hidden = true;
  document.body.appendChild(bar);
  var current = null;

  function button(label, title, run) {
    var b = document.createElement('button');
    b.type = 'button'; b.textContent = label; b.title = title; b.setAttribute('aria-label', title);
    b.addEventListener('click', function (ev) { ev.stopPropagation(); run(); });
    bar.appendChild(b);
  }
  function show(sec) {
    current = sec;
    var n = +sec.dataset.sec;
    bar.innerHTML = '';
    var name = document.createElement('b');
    name.textContent = sec.dataset.label;
    bar.appendChild(name);
    button('↑', 'Move section up', function () { ed.op('up', n); });
    button('↓', 'Move section down', function () { ed.op('down', n); });
    var photos = (sec.dataset.photos || '').split(',');
    if (photos.indexOf('image') > -1) button('Change photo', 'Change the photo', function () { changePhoto(n, 'image'); });
    var inset = sec.querySelector('.hero-inset');
    if (inset && getComputedStyle(inset).display !== 'none') button('Second photo', 'Change the second photo', function () { changePhoto(n, 'inset', undefined, inset); });
    if (photos.indexOf('images') > -1) button('+ Photo', 'Add a photo', function () { changePhoto(n, 'images', sec.querySelectorAll('[data-img="images"]').length); });
    if (sec.dataset.items) button('+ Point', 'Add a line', function () {
      ed.field(n, 'items', lines(sec).concat('New point | Describe it here').join('\n')).then(ed.reload);
    });
    if (sec.dataset.auto) {
      var a = document.createElement('a');
      a.href = sec.dataset.auto; a.target = '_top'; a.textContent = 'Manage ↗';
      bar.appendChild(a);
    }
    var add = document.createElement('select');
    add.setAttribute('aria-label', 'Add a section below');
    add.innerHTML = '<option value="">+ Add below</option>';
    ed.types().forEach(function (t) { add.add(new Option(t[1], t[0])); });
    add.addEventListener('change', function () { if (add.value) ed.op('add', n, add.value); });
    bar.appendChild(add);
    button('✕', 'Remove section', function () { if (window.parent.confirm('Remove this section?')) ed.op('remove', n); });
    bar.hidden = false;
    place();
  }
  function place() {
    if (!current) return;
    var r = current.getBoundingClientRect();
    bar.style.top = Math.max(8, r.top + 8) + 'px';
    bar.style.right = '8px';
    document.querySelectorAll('.ed-on').forEach(function (s) { s.classList.remove('ed-on'); });
    current.classList.add('ed-on');
  }
  addEventListener('scroll', function () { place(); chip.hidden = true; }, { passive: true });

  /* remove a single gallery photo */
  var chip = document.createElement('button');
  chip.type = 'button'; chip.className = 'ed-chip'; chip.textContent = 'Remove photo'; chip.hidden = true;
  document.body.appendChild(chip);
  chip.addEventListener('click', function (ev) {
    ev.stopPropagation();
    ed.op('unphoto', +chip.dataset.sec, chip.dataset.k);
  });

  document.addEventListener('mouseover', function (ev) {
    if (ev.target.closest('.ed-bar,.ed-chip')) return;
    var sec = ev.target.closest('[data-sec]');
    if (sec && sec !== current) show(sec);
    var photo = ev.target.closest('[data-img="images"]');
    if (photo) {
      var r = photo.getBoundingClientRect();
      chip.style.top = (r.bottom - 40) + 'px';
      chip.style.left = (r.left + 8) + 'px';
      chip.dataset.sec = secOf(photo);
      chip.dataset.k = photo.dataset.k;
      chip.hidden = false;
    } else chip.hidden = true;
  });

  /* clicks edit; they do not book, navigate or open */
  window.addEventListener('click', function (ev) {
    var t = ev.target;
    if (t.closest('.ed-bar,.ed-chip,[data-menu],.banner')) return;
    var img = t.closest('[data-img]');
    var logo = t.closest('.brand');
    var link = t.closest('nav a');
    if (img || logo || link || t.closest('[data-book],a,summary')) { ev.preventDefault(); ev.stopPropagation(); }
    if (img) changePhoto(secOf(img), img.dataset.img, img.dataset.k, img);
    else if (logo) ed.pickLogo();
    else if (link) window.parent.location.href = link.href;
    else {
      var sec = t.closest('[data-sec]');
      if (sec && sec !== current) show(sec);   // touch screens have no pointer to follow
    }
  }, true);

  // come back to the same place after a reload
  var key = 'canvas-scroll-' + location.search;
  scrollTo(0, +sessionStorage.getItem(key) || 0);
  addEventListener('pagehide', function () { sessionStorage.setItem(key, scrollY); });
})();
