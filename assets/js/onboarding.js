// Small helpers for the setup steps.
(function () {
  var form = document.getElementById('step-form');
  var countries = {
    NG: ['NGN', 'Africa/Lagos'], GH: ['GHS', 'Africa/Accra'], KE: ['KES', 'Africa/Nairobi'], ZA: ['ZAR', 'Africa/Johannesburg'],
    US: ['USD', 'America/New_York'], GB: ['GBP', 'Europe/London'], DE: ['EUR', 'Europe/Berlin']
  };

  var slugTimer;
  form.addEventListener('input', function (ev) {
    var box = ev.target;
    if (!box.matches('[data-slug]')) return;
    box.value = box.value.toLowerCase().replace(/[^a-z0-9-]/g, '-');
    var state = form.querySelector('[data-slug-state]');
    clearTimeout(slugTimer);
    slugTimer = setTimeout(function () {
      fetch(box.dataset.check + '?check=' + encodeURIComponent(box.value), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          state.textContent = d.ok ? 'This address is available.' : 'Not available. Try another (3 to 63 characters).';
          state.className = 'mt-1 block text-xs ' + (d.ok ? 'text-emerald-600' : 'text-rose-600');
        });
    }, 400);
  });

  var add = form.querySelector('[data-add-service]');
  if (add) add.addEventListener('click', function () {
    var rows = form.querySelectorAll('[data-own-row]');
    var row = rows[rows.length - 1].cloneNode(true);
    row.querySelectorAll('input').forEach(function (i) { i.value = i.name === 'own_minutes[]' ? '30' : ''; });
    form.querySelector('[data-own]').appendChild(row);
    row.querySelector('input').focus();
  });

  form.addEventListener('change', function (ev) {
    var t = ev.target;
    if (t.matches('[data-country]')) {
      form.querySelector('[data-currency]').value = countries[t.value][0];
      form.querySelector('[data-timezone]').value = countries[t.value][1];
    }
    if (t.matches('[data-logo]') && t.files[0]) {
      var img = document.createElement('img');
      img.src = URL.createObjectURL(t.files[0]); img.alt = ''; img.className = 'h-full w-full object-contain';
      document.querySelector('[data-logo-box]').replaceChildren(img);
    }
    // choosing a type of business loads its suggested services
    if (t.matches('[data-industry]')) {
      var action = document.createElement('input');
      action.type = 'hidden'; action.name = 'action'; action.value = 'pick';
      form.appendChild(action);
      form.noValidate = true;
      form.submit();
    }
  });
})();
