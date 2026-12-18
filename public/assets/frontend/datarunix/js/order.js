/* BackupBot order page (personal link from the e-mails): option -> price, billing data (ANAF), proforma.
   Endpoints (POST {base}/quote|lookup|cities|create|cancel) and fields are the same as before. Plain JS, no jQuery. */
(function () {
  'use strict';
  var root = document.getElementById('bbOrder');
  if (!root) return;
  var base = root.getAttribute('data-base');
  var failed = root.getAttribute('data-failed') || '';
  var form = document.getElementById('formBbOrder');
  var msgBox = document.getElementById('bbOrderMsg');
  var $ = function (id) { return document.getElementById(id); };

  // Server messages are dictionary texts or already escaped by the server (the old code used .html() too), so innerHTML is kept
  // for them; the loading state and the generic failure text are set with textContent.
  function show(box, cls, html, isText) {
    if (!box) return;
    box.className = box.className.replace(/\s*\b(err|ok|warn)\b/g, '') + (cls ? ' ' + cls : '');
    if (isText) box.textContent = html; else box.innerHTML = html;
  }

  function post(action, data, box, done) {
    if (box) show(box, '', '…', true);
    var body = data instanceof URLSearchParams ? data : new URLSearchParams(data || {});
    fetch(base + '/' + action, {
      method: 'POST', body: body, credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.status === 'success') { if (box) show(box, '', '', true); done(res); }
        else if (box) { if (res && res.message) show(box, 'err', res.message); else show(box, 'err', failed, true); }
      })
      .catch(function () { if (box) show(box, 'err', failed, true); });
  }

  function choice() {
    var checked = form.querySelector('input[name="purpose"]:checked');
    var purpose = checked ? checked.value : '';
    var productId = '';
    form.querySelectorAll('.bb-order-plan').forEach(function (s) {
      var on = s.getAttribute('data-purpose') === purpose;
      s.disabled = !on;
      if (on) productId = s.value;
    });
    $('bbOrderProduct').value = productId;
    return { purpose: purpose, product_id: productId };
  }

  function quote() {
    post('quote', choice(), msgBox, function (res) {
      $('bbOrderLine').innerHTML = res.line; // escaped by the server (esc())
      if ($('bbOrderNet')) $('bbOrderNet').textContent = res.net;
      if ($('bbOrderVat')) $('bbOrderVat').textContent = res.vat;
      $('bbOrderGross').textContent = res.gross;
    });
  }

  function cities(list, selected) {
    var sel = $('bbOrderCity');
    while (sel.options.length > 1) sel.remove(1);
    (list || []).forEach(function (c) {
      var o = document.createElement('option');
      o.value = c.id; o.textContent = c.name;
      sel.appendChild(o);
    });
    if (selected) sel.value = String(selected);
  }

  function decode(html) { // the server sends the company name escaped
    var t = document.createElement('textarea');
    t.innerHTML = html;
    return t.value;
  }

  if (form) {
    quote();
    form.addEventListener('change', function (e) {
      if (e.target.matches('input[name="purpose"], .bb-order-plan')) quote();
    });

    $('bbOrderDistrict').addEventListener('change', function () {
      if (!this.value) { cities([], null); return; }
      post('cities', { district_id: this.value }, null, function (res) { cities(res.cities, null); });
    });

    $('bbOrderLookup').addEventListener('click', function () {
      var box = $('bbOrderLookupMsg');
      post('lookup', {}, box, function (res) {
        $('bbOrderCompany').value = decode(res.name);
        if (res.reg) $('bbOrderReg').value = res.reg;
        if (res.street) $('bbOrderStreet').value = res.street;
        if (res.postal) $('bbOrderPostal').value = res.postal;
        if (res.district_id) {
          $('bbOrderDistrict').value = String(res.district_id);
          cities(res.cities, res.city_id);
        }
        show(box, 'ok', '&#10004; ' + res.message); // dictionary text
      });
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      choice();
      var btn = $('bbOrderSubmit');
      btn.disabled = true;
      post('create', new URLSearchParams(new FormData(form)), msgBox, function (res) {
        show(msgBox, 'ok', res.message);
        form.remove();
        window.setTimeout(function () { window.location.reload(); }, 4000);
      });
      window.setTimeout(function () { btn.disabled = false; }, 2500);
      root.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  }

  var ask = $('bbOrderCancelAsk'), box = $('bbOrderCancelBox');
  if (ask) {
    ask.addEventListener('click', function () { box.hidden = false; });
    $('bbOrderCancelNo').addEventListener('click', function () { box.hidden = true; });
    $('bbOrderCancel').addEventListener('click', function () {
      post('cancel', { order_id: this.getAttribute('data-order') }, msgBox, function (res) {
        show(msgBox, 'ok', res.message);
        window.setTimeout(function () { window.location.reload(); }, 1500);
      });
    });
  }
})();
