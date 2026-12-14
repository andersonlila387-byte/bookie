// Website editor: saves the draft as the owner works, on the left panel or directly on the page.
(function () {
  var form = document.getElementById('page-form');
  var design = document.getElementById('design-form');
  var frame = document.getElementById('preview');
  var state = document.querySelector('[data-state]');
  var config = JSON.parse(document.getElementById('editor-data').textContent);
  var token = document.querySelector('[name="_csrf"]').value;
  var timer, queue = Promise.resolve();

  function say(text) { state.textContent = text; }

  // keep the same sections open across saves
  document.querySelectorAll('[data-section]').forEach(function (d) {
    var key = 'open-' + d.dataset.section;
    if (sessionStorage.getItem(key)) d.open = true;
    d.addEventListener('toggle', function () { sessionStorage.setItem(key, d.open ? '1' : ''); });
  });

  // one change at a time, in the order they were made
  function send(data) {
    var run = function () {
      data.set('_csrf', token);
      say('Saving…');
      return fetch(location.href, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Editor': '1' } })
        .then(function (r) {
          return r.json().then(function (d) {
            if (!r.ok) throw new Error(d.error || 'Not saved');
            say('Saved. Publish to put it online');
            return d;
          });
        });
    };
    queue = queue.then(run, run);
    return queue.catch(function (e) { say(e.message === 'Failed to fetch' ? 'Not saved. Check your connection' : e.message); throw e; });
  }
  function body(values) {
    var data = new FormData();
    Object.keys(values).forEach(function (k) { data.set(k, values[k]); });
    return data;
  }

  /* left panel typing */
  function save() {
    if (!form) return Promise.resolve();
    var data = new FormData(form);
    Array.from(data.keys()).forEach(function (k) { if (k.indexOf('photo') === 0) data.delete(k); });
    data.set('do', 'autosave');
    clearTimeout(timer);
    timer = null;
    return send(data).then(function () { frame.contentWindow.location.reload(); });
  }
  if (form) {
    form.addEventListener('input', function (ev) {
      if (ev.target.type === 'file') return;
      clearTimeout(timer);
      timer = setTimeout(save, 900);
    });
    form.addEventListener('change', function (ev) {
      if (ev.target.matches('[data-upload]') && ev.target.files.length) { clearTimeout(timer); form.requestSubmit(form.querySelector('[value="save"]')); }
    });
    form.addEventListener('submit', function () { clearTimeout(timer); });
  }

  /* keep the panel's boxes in step with changes made on the page, so a later save does not undo them */
  function mirror(i, key, value, k) {
    if (!form) return;
    if (k === undefined) {
      var box = form.elements['sec[' + i + '][' + key + ']'];
      if (box) box.value = value;
    } else {
      var all = form.querySelectorAll('[name="sec[' + i + '][' + key + '][]"]');
      if (all[k]) all[k].value = value;
    }
  }

  function chooseFile(run) {
    var input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/jpeg,image/png,image/webp';
    input.addEventListener('change', function () {
      if (!input.files.length) return;
      if (input.files[0].size > 8 * 1024 * 1024) return say('Choose a picture under 8MB');
      run(input.files[0]);
    });
    input.click();
  }

  window.bookieEditor = {
    types: function () { return config.types; },
    reload: function () { location.reload(); },
    field: function (i, key, value, k) {
      mirror(i, key, value, k);
      var data = { do: 'field', i: i, key: key, value: value };
      if (k !== undefined) data.k = k;
      return send(body(data));
    },
    op: function (op, i, arg) {
      var go = function () { return send(body({ do: 'op', op: op, i: i, arg: arg === undefined ? '' : arg })).then(function () { location.reload(); }); };
      return timer ? save().then(go) : go();
    },
    pickPhoto: function (i, key, k, done) {
      chooseFile(function (file) {
        var data = body({ do: 'upload' });
        data.set('file', file);
        var index = k === undefined ? undefined : +k;
        send(data).then(function (d) {
          var added = key === 'images' && form && !form.querySelectorAll('[name="sec[' + i + '][' + key + '][]"]')[index];
          return window.bookieEditor.field(i, key, d.path, index).then(function () {
            if (key === 'images' && (added || !form)) location.reload();
            else done(d.url);
          });
        });
      });
    },
    pickLogo: function () {
      chooseFile(function (file) {
        var data = body({ do: 'logo' });
        data.set('file', file);
        send(data).then(function () { location.reload(); });
      });
    },
    setting: function (key, value) { return send(body({ do: 'setting', key: key, value: value })); },
    pageTitle: function (value) {
      if (form) form.elements.page_title.value = value;
      return send(body({ do: 'page_title', value: value }));
    }
  };

  /* colours and font: shown on the page at once, then saved to the draft */
  if (design) {
    var readable = function (hex) {
      var n = parseInt(hex.slice(1), 16);
      return ((n >> 16) * 299 + ((n >> 8) & 255) * 587 + (n & 255) * 114) / 1000 > 150 ? '#171512' : '#ffffff';
    };
    design.addEventListener('input', function (ev) {
      var t = ev.target, style = frame.contentDocument.body.style;
      if (t.name === 'accent') { style.setProperty('--accent', t.value); style.setProperty('--on-accent', readable(t.value)); }
      if (t.name === 'dark') { style.setProperty('--deep', t.value); style.setProperty('--on-deep', readable(t.value)); }
      if (t.name === 'bg') { style.setProperty('--bg', t.value); style.setProperty('--ink', readable(t.value)); }
      if (t.type === 'color') t.dataset.used = '1';
    });
    design.addEventListener('change', function (ev) {
      if (ev.target.type === 'file') return design.requestSubmit();
      if (!ev.target.matches('[type="color"],select')) return;
      var data = body({ do: 'design_look' });
      ['accent', 'dark', 'bg'].forEach(function (name) { var box = design.elements[name]; data.set(name, box.dataset.used ? box.value : ''); });
      data.set('font', design.elements.font.value);
      send(data).then(function () { frame.contentWindow.location.reload(); });
    });
  }
  document.querySelectorAll('[data-pick-logo]').forEach(function (b) { b.addEventListener('click', window.bookieEditor.pickLogo); });

  /* see the page at phone, tablet and computer widths */
  var widths = document.querySelectorAll('[data-width]');
  widths.forEach(function (b) {
    b.addEventListener('click', function () {
      frame.style.maxWidth = b.dataset.width;
      widths.forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
    });
  });
})();
