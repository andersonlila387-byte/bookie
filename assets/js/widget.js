// Multi-step booking: services -> method & provider -> date & time -> details -> done
(function () {
  var D = JSON.parse(document.getElementById('data').textContent);
  var root = document.getElementById('widget');
  var state = { step: 1, picked: [], method: '', provider: 0, date: D.today, start: '', startLabel: '', hold: null, form: {}, answers: {}, result: null, error: '' };

  if (D.preselect) D.services.forEach(function (s) { if (s.slug === D.preselect) { state.picked = [s.id]; state.step = 2; } });

  function el(tag, attrs, kids) {
    var n = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k.slice(0, 2) === 'on') n.addEventListener(k.slice(2), attrs[k]);
      else if (attrs[k] !== false && attrs[k] != null) n.setAttribute(k, attrs[k] === true ? '' : attrs[k]);
    });
    [].concat(kids || []).forEach(function (c) { if (c != null && c !== false) n.appendChild(typeof c === 'object' ? c : document.createTextNode(c)); });
    return n;
  }
  function chosen() { return D.services.filter(function (s) { return state.picked.indexOf(s.id) > -1; }); }
  function total() { return chosen().reduce(function (a, s) { return a + s.price; }, 0); }
  function money(v) { return D.symbol + v.toLocaleString('en-US', { minimumFractionDigits: 2 }); }
  function intersect(key) {
    var list = chosen();
    return list.length ? list[0][key].filter(function (v) { return list.every(function (s) { return s[key].indexOf(v) > -1; }); }) : [];
  }
  function api(path, body) {
    var opts = body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) } : {};
    return fetch(D.api + path, opts).then(function (r) { return r.json(); }).then(function (j) { if (j.error) throw new Error(j.error); return j; });
  }
  function go(step) { state.step = step; state.error = ''; render(); }
  function primary(label, onclick, disabled) { return el('button', { type: 'button', class: 'btn-primary mt-4 w-full py-3', onclick: onclick, disabled: disabled }, label); }
  function back(step) { return el('button', { type: 'button', class: 'mb-3 text-sm font-semibold text-accent', onclick: function () { go(step); } }, '← Back'); }
  function heading(title, sub) { return el('div', { class: 'mb-4' }, [el('h2', { class: 'text-lg font-bold' }, title), sub ? el('p', { class: 'text-sm text-slate-500' }, sub) : null]); }

  function progress() {
    return el('ol', { class: 'mb-5 flex items-center justify-between' }, [1, 2, 3, 4].map(function (n) {
      var cls = n < state.step ? 'bg-brand-500 text-white' : n === state.step ? 'bg-accent text-white' : 'bg-slate-100 text-slate-400';
      return el('li', { class: 'grid h-7 w-7 place-items-center rounded text-xs font-bold ' + cls }, n < state.step ? '✓' : String(n));
    }));
  }

  function stepServices() {
    var wrap = el('div', {}, [heading('What would you like to book?', 'Pick one or more services to see availability.')]);
    var cats = [];
    D.services.forEach(function (s) { if (cats.indexOf(s.category) < 0) cats.push(s.category); });
    cats.forEach(function (c) {
      wrap.appendChild(el('h3', { class: 'mb-2 mt-3 text-xs font-bold uppercase text-slate-400' }, c));
      wrap.appendChild(el('div', { class: 'grid gap-2 sm:grid-cols-2' }, D.services.filter(function (s) { return s.category === c; }).map(function (s) {
        var on = state.picked.indexOf(s.id) > -1;
        return el('button', { type: 'button', 'aria-pressed': String(on), class: 'rounded-md border p-3 text-left ' + (on ? 'border-accent bg-accent/10' : 'border-slate-200 hover:border-accent'), onclick: function () {
          if (on) state.picked.splice(state.picked.indexOf(s.id), 1); else state.picked.push(s.id);
          state.start = ''; state.hold = null; state.provider = 0; render();
        } }, [el('span', { class: 'block text-sm font-semibold' }, s.name), el('span', { class: 'text-xs text-slate-500' }, s.minutes + ' min · ' + s.priceLabel)]);
      })));
    });
    if (!D.services.length) wrap.appendChild(el('p', { class: 'empty' }, 'No services are published yet.'));
    var possible = intersect('providers').length > 0;
    if (state.picked.length && !possible) wrap.appendChild(el('p', { class: 'mt-3 text-sm text-rose-600' }, 'No single provider offers all of these. Please book them separately.'));
    wrap.appendChild(primary('Continue' + (state.picked.length ? ' · ' + money(total()) : ''), function () { go(2); }, !state.picked.length || !possible));
    return wrap;
  }

  function stepProvider() {
    var methods = intersect('methods');
    if (!methods.length) methods = chosen()[0].methods;
    if (methods.indexOf(state.method) < 0) state.method = methods[0];
    function option(label, on, pick) { return el('button', { type: 'button', class: 'rounded-md border p-3 text-sm font-semibold ' + (on ? 'border-accent bg-accent text-white' : 'border-slate-200'), onclick: function () { pick(); render(); } }, label); }
    return el('div', {}, [back(1), heading('How and with whom?'),
      el('p', { class: 'label' }, 'Meeting method'),
      el('div', { class: 'mb-4 grid grid-cols-2 gap-2' }, methods.map(function (m) { return option(D.labels[m] || m, state.method === m, function () { state.method = m; }); })),
      el('p', { class: 'label' }, 'Provider'),
      el('div', { class: 'grid grid-cols-2 gap-2' }, [option('Any available', !state.provider, function () { state.provider = 0; state.start = ''; })].concat(intersect('providers').map(function (id) {
        return option(D.providers[id], state.provider === id, function () { state.provider = id; state.start = ''; });
      }))),
      primary('Continue', function () { go(3); })]);
  }

  function stepTime() {
    var list = el('div', { class: 'grid max-h-64 grid-cols-3 gap-2 overflow-y-auto' }, el('p', { class: 'col-span-3 text-sm text-slate-400' }, 'Loading times…'));
    var next = primary('Continue', reserve, !state.start);
    var requested = state.date;
    api('slots.php?tenant=' + D.tenant + '&services=' + state.picked.join(',') + '&provider=' + state.provider + '&date=' + requested).then(function (j) {
      if (requested !== state.date) return;
      list.textContent = '';
      if (!j.slots.length) list.appendChild(el('p', { class: 'col-span-3 text-sm text-slate-500' }, 'No free times on this day. Try another date.'));
      j.slots.forEach(function (s) {
        var b = el('button', { type: 'button', class: 'rounded-md border py-2 text-sm font-semibold ' + (state.start === s.start ? 'border-accent bg-accent text-white' : 'border-slate-200 hover:border-accent'), onclick: function () {
          state.start = s.start; state.startLabel = s.label;
          list.querySelectorAll('button').forEach(function (x) { x.className = 'rounded-md border border-slate-200 py-2 text-sm font-semibold hover:border-accent'; });
          b.className = 'rounded-md border border-accent bg-accent py-2 text-sm font-semibold text-white';
          next.disabled = false;
        } }, s.label);
        list.appendChild(b);
      });
    }).catch(function (e) { list.textContent = e.message; });
    return el('div', {}, [back(2), heading('Pick a date & time', 'Times shown in ' + D.timezone),
      el('label', { class: 'label', for: 'date' }, 'Date'),
      el('input', { id: 'date', type: 'date', class: 'input mb-4', value: state.date, min: D.today, max: D.maxDate, onchange: function (ev) { state.date = ev.target.value; state.start = ''; render(); } }),
      el('p', { class: 'label' }, 'Available times'), list, next]);
  }

  function reserve() {
    api('hold.php', { tenant: D.tenant, services: state.picked, provider: state.provider, start: state.start, replace: state.hold ? state.hold.token : '' })
      .then(function (h) { state.hold = h; go(4); })
      .catch(function (e) { state.start = ''; state.error = e.message; render(); });
  }

  function input(key, label, type, required, value, store) {
    var common = { class: 'input', id: 'f_' + key, required: required, oninput: function (ev) { store[key] = ev.target.type === 'checkbox' ? (ev.target.checked ? 'Yes' : '') : ev.target.value; } };
    var control;
    if (type === 'textarea') control = el('textarea', common, value || '');
    else if (type.options) control = el('select', common, [el('option', { value: '' }, 'Choose…')].concat(type.options.map(function (o) { return el('option', { value: o, selected: o === value }, o); })));
    else if (type === 'checkbox') { common.class = 'check'; common.type = 'checkbox'; common.checked = !!value; control = el('input', common); }
    else { common.type = type; common.value = value || ''; control = el('input', common); }
    return el('div', { class: 'mb-3' }, [el('label', { class: 'label', for: 'f_' + key }, label), control]);
  }

  function stepDetails() {
    var f = state.form;
    var seen = {}, extra = [];
    chosen().forEach(function (s) { s.fields.forEach(function (q) {
      if (seen[q.id]) return; seen[q.id] = 1;
      extra.push(input(String(q.id), q.label, q.type === 'select' ? { options: q.options } : q.type, q.required, state.answers[q.id], state.answers));
    }); });
    var label = D.pays && total() > 0 ? 'Continue to payment · ' + money(total()) : 'Confirm booking' + (total() > 0 ? ' · ' + money(total()) : '');
    var submit = el('button', { type: 'submit', class: 'btn-primary mt-2 w-full py-3' }, label);
    var form = el('form', { onsubmit: function (ev) {
      ev.preventDefault(); submit.disabled = true;
      api('book.php', { tenant: D.tenant, services: state.picked, hold: state.hold.token, method: state.method, answers: state.answers,
        first: f.first, last: f.last, email: f.email, phone: f.phone || '', coupon: f.coupon || '', website: f.website || '' })
        .then(function (r) { state.result = r; go(5); })
        .catch(function (e) { state.error = e.message; if (/expired|taken/.test(e.message)) { state.step = 3; state.start = ''; state.hold = null; } render(); });
    } }, [
      input('first', 'First name', 'text', true, f.first, f), input('last', 'Last name', 'text', true, f.last, f), input('email', 'Email', 'email', true, f.email, f), input('phone', 'Phone (optional)', 'tel', false, f.phone, f),
      el('input', { type: 'text', name: 'website', tabindex: '-1', autocomplete: 'off', class: 'hidden', oninput: function (ev) { f.website = ev.target.value; } })
    ].concat(extra, [
      total() > 0 ? input('coupon', 'Discount code (optional)', 'text', false, f.coupon, f) : null,
      el('div', { class: 'mb-2 rounded-md bg-slate-50 p-3 text-sm' }, [el('b', {}, chosen().map(function (s) { return s.name; }).join(', ')),
        el('p', { class: 'text-slate-500' }, state.date + ' at ' + state.startLabel), el('p', { class: 'text-slate-500' }, 'With: ' + state.hold.providerName + ' · ' + (total() > 0 ? money(total()) : 'Free'))]),
      el('p', { class: 'text-xs text-slate-400' }, 'This time is reserved for you for ' + state.hold.minutes + ' minutes.'), submit
    ]));
    return el('div', {}, [back(3), heading('Your details', state.date + ' · ' + state.startLabel), form]);
  }

  function stepDone() {
    var r = state.result;
    return el('div', { class: 'py-6 text-center' }, [
      el('div', { class: 'mx-auto mb-3 grid h-12 w-12 place-items-center rounded-full bg-emerald-100 text-xl text-emerald-700' }, '✓'),
      heading(r.payUrl ? 'Almost done' : 'Booking confirmed', r.when),
      el('p', { class: 'text-sm' }, 'Reference ' + r.reference),
      r.saved ? el('p', { class: 'text-sm text-emerald-700' }, 'Discount applied: ' + r.saved + ' off') : null,
      r.payUrl ? el('a', { class: 'btn-primary mt-4 w-full py-3', href: r.payUrl, target: '_top' }, 'Pay now') : null,
      r.payUrl ? el('p', { class: 'mt-2 text-xs text-slate-500' }, 'Pay within ' + r.payMinutes + ' minutes to keep this time.') : null,
      el('a', { class: 'mt-4 block text-sm font-semibold underline', href: r.manage, target: '_blank', rel: 'noopener' }, 'Manage, reschedule or cancel')
    ]);
  }

  function render() {
    root.textContent = '';
    if (state.step < 5) root.appendChild(progress());
    if (state.error) root.appendChild(el('p', { role: 'alert', class: 'mb-3 rounded-md bg-rose-50 p-3 text-sm text-rose-700' }, state.error));
    root.appendChild([stepServices, stepProvider, stepTime, stepDetails, stepDone][state.step - 1]());
    if (window.parent !== window) window.parent.postMessage({ bookieHeight: document.body.scrollHeight }, '*');
  }
  render();
})();
