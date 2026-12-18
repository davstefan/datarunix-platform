/* DataRunix site: mobile menu, film modal, reduced motion, Cookiebot loader, forms, trial. No jQuery. */
(function () {
  'use strict';
  var d = document;

  // mobile menu
  var mb = d.querySelector('.mb'), nav = d.querySelector('nav.m');
  if (mb && nav) {
    mb.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      mb.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    nav.addEventListener('click', function (e) {
      if (e.target.tagName === 'A') { nav.classList.remove('open'); mb.setAttribute('aria-expanded', 'false'); }
    });
  }

  // header: compact bar (smaller logo) once the page is scrolled; CSS keeps the page flow unchanged
  var hd = d.querySelector('.hd');
  if (hd) {
    // home menu anchors (Cum funcționează, Securitate): the link of the section in view is marked like a current page
    var spy = [].slice.call(d.querySelectorAll('nav.m a[href^="#"]')).map(function (a) {
      return { a: a, s: d.getElementById(a.getAttribute('href').slice(1)) };
    }).filter(function (x) { return x.s; });
    var cur = null, ticking = false;
    var markSection = function () {
      ticking = false;
      var line = hd.offsetHeight + 40, best = null;
      spy.forEach(function (x) { var r = x.s.getBoundingClientRect(); if (r.top <= line && r.bottom > line) { best = x; } });
      if (best === cur) { return; }
      cur = best;
      spy.forEach(function (x) {
        x.a.classList.toggle('on', x === best);
        if (x === best) { x.a.setAttribute('aria-current', 'location'); } else { x.a.removeAttribute('aria-current'); }
      });
    };
    var onScroll = function () {
      hd.classList.toggle('sc', window.scrollY > 24);
      if (spy.length && !ticking) { ticking = true; window.requestAnimationFrame(markSection); }
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  // hero animation: prefers-reduced-motion shows only the poster
  var hv = d.querySelector('.stage video');
  if (hv && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    hv.removeAttribute('autoplay');
    hv.pause();
    hv.load();
  }

  // film modal: the file loads only when it opens; Esc, click outside and X close it and stop the film
  var fm = d.getElementById('film-modal');
  if (!fm) { return; }
  var fv = fm.querySelector('video'), opener = null;
  function openFilm(e) {
    e.preventDefault();
    opener = d.activeElement;
    if (!fv.getAttribute('src')) { fv.setAttribute('src', fv.getAttribute('data-src')); }
    fm.classList.add('on');
    fm.querySelector('.x').focus();
    var p = fv.play(); if (p && p.catch) { p.catch(function () { }); }
  }
  function closeFilm() {
    if (!fm.classList.contains('on')) { return; }
    fv.pause();
    fm.classList.remove('on');
    if (opener) { opener.focus(); }
  }
  d.querySelectorAll('[data-film]').forEach(function (b) { b.addEventListener('click', openFilm); });
  fm.querySelector('.x').addEventListener('click', closeFilm);
  fm.addEventListener('click', function (e) { if (e.target === fm) { closeFilm(); } });
  d.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeFilm(); } });
})();

/* Cookiebot, loaded late so it does not block the first paint: at the first interaction or 3.5 s after load.
   Manual blocking: nothing that sets cookies runs before consent (the Google tag below waits for it). */
(function () {
  'use strict';
  var loaded = false;
  function loadCookiebot() {
    if (loaded) { return; }
    loaded = true;
    var s = document.createElement('script');
    s.id = 'Cookiebot';
    s.src = 'https://consent.cookiebot.com/uc.js';
    s.setAttribute('data-cbid', '14cdd11e-7d71-45b3-8d6b-055e5a036fef');
    s.setAttribute('data-blockingmode', 'manual');
    s.async = true;
    document.head.appendChild(s);
  }
  ['scroll', 'pointerdown', 'keydown', 'touchstart'].forEach(function (e) {
    window.addEventListener(e, loadCookiebot, { once: true, passive: true });
  });
  window.addEventListener('load', function () { setTimeout(loadCookiebot, 3500); });
})();

/* Google tag (GA4 + Google Ads; ids on the site.js <script>: data-ga, data-ads, data-ads-lead).
   Loaded only after consent to statistics or marketing; Consent Mode v2 follows the Cookiebot choices:
   analytics_storage = statistics, ad_storage / ad_user_data / ad_personalization = marketing (updated when they change).
   Google Ads (config + conversions) only with marketing consent. window.drLead() records the "lead" conversion (trial confirmed). */
(function () {
  'use strict';
  var me = document.querySelector('script[data-ga]');
  var ga = me ? me.getAttribute('data-ga') : '';
  var ads = me ? me.getAttribute('data-ads') : '';
  var lead = me ? me.getAttribute('data-ads-lead') : '';
  var loaded = false, adsOn = false;
  window.drLead = function () { };
  if (!ga) { return; }
  window.dataLayer = window.dataLayer || [];
  function gtag() { window.dataLayer.push(arguments); }
  function state(c) {
    var st = c.statistics ? 'granted' : 'denied', mk = c.marketing ? 'granted' : 'denied';
    return { analytics_storage: st, ad_storage: mk, ad_user_data: mk, ad_personalization: mk };
  }
  function apply() {
    var c = window.Cookiebot && window.Cookiebot.consent;
    if (!c) { return; }
    if (loaded) {
      gtag('consent', 'update', state(c));
    } else {
      if (!c.statistics && !c.marketing) { return; }
      loaded = true;
      gtag('consent', 'default', state(c));
      gtag('js', new Date());
      gtag('config', ga);
      var s = document.createElement('script');
      s.async = true;
      s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ga);
      document.head.appendChild(s);
    }
    if (c.marketing && ads && !adsOn) { adsOn = true; gtag('config', ads); }
  }
  ['CookiebotOnConsentReady', 'CookiebotOnAccept', 'CookiebotOnDecline'].forEach(function (e) { window.addEventListener(e, apply); });
  window.drLead = function () {
    var c = window.Cookiebot && window.Cookiebot.consent;
    if (adsOn && lead && c && c.marketing) { gtag('event', 'conversion', { send_to: lead, value: 1.0, currency: 'RON' }); }
  };
})();

// forms (contact, ...): same endpoints and server checks as before (Turnstile, required fields), no jQuery.
// The messages come from the page (data-msg-*, dictionary); the server's message is shown as text, never as HTML.
(function () {
  var d = document, forms = d.querySelectorAll('form[data-ajaxform]');
  if (!forms.length) { return; }

  // Cloudflare Turnstile: loaded when a form comes near the screen or gets focus
  var ts = false;
  function loadTurnstile() {
    if (ts) { return; } ts = true;
    var s = d.createElement('script');
    s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js'; s.async = true; s.defer = true;
    d.head.appendChild(s);
  }
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (en) { if (en.some(function (x) { return x.isIntersecting; })) { loadTurnstile(); io.disconnect(); } }, { rootMargin: '300px' });
    forms.forEach(function (f) { io.observe(f); });
  } else { loadTurnstile(); }

  var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  forms.forEach(function (f) {
    var msg = f.querySelector('.fmsg'), btn = f.querySelector('button[type="submit"]');
    f.addEventListener('focusin', loadTurnstile);
    function say(text, cls) { msg.className = 'fmsg' + (cls ? ' ' + cls : ''); msg.textContent = text || ''; }
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var bad = null, badEmail = false;
      f.querySelectorAll('[required]').forEach(function (el) {
        var empty = !el.value.trim(), wrong = !empty && el.type === 'email' && !EMAIL.test(el.value.trim());
        el.setAttribute('aria-invalid', empty || wrong ? 'true' : 'false');
        if ((empty || wrong) && !bad) { bad = el; }
        if (wrong) { badEmail = true; }
      });
      if (bad) { say(badEmail ? f.dataset.msgEmail : f.dataset.msgRequired, 'err'); bad.focus(); return; }
      btn.disabled = true; say(f.dataset.msgSending, '');
      fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (r) {
          if (r && r.status === 'success') {
            say(r.message || f.dataset.msgOk, 'ok');
            f.querySelectorAll('input:not([type=hidden]), textarea').forEach(function (el) { el.value = ''; el.removeAttribute('aria-invalid'); });
          } else { say((r && r.message) || f.dataset.msgError, 'err'); }
        })
        .catch(function () { say(f.dataset.msgError, 'err'); })
        .then(function () { btn.disabled = false; if (window.turnstile) { try { window.turnstile.reset(); } catch (x) { } } });
    });
  });
})();

// Trial page (#trialBox): company check -> request (Turnstile) -> e-mail code -> done; same endpoints as the old page.
// Server messages are dictionary texts (the e-mail address escaped on the server); errors are shown as text only.
(function () {
  var d = document, box = d.getElementById('trialBox');
  if (!box) { return; }
  var base = box.dataset.base, $ = function (id) { return d.getElementById(id); };
  var ts = false;
  function loadTurnstile() {
    if (ts) { return; } ts = true;
    var s = d.createElement('script'); s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js'; s.async = true; s.defer = true; d.head.appendChild(s);
  }
  loadTurnstile();
  function say(el, text, cls, html) { el.className = el.className.replace(/\s?(ok|err|warn)\b/g, '') + (cls ? ' ' + cls : ''); if (html) { el.innerHTML = text || ''; } else { el.textContent = text || ''; } }
  function post(action, body, msg, btn, done) {
    if (btn) { btn.disabled = true; }
    say(msg, box.dataset.msgSending, '');
    fetch(base + '/' + action, { method: 'POST', body: body, headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (r) { if (r && r.status === 'success') { say(msg, ''); done(r); } else { say(msg, (r && r.message) || box.dataset.msgError, 'err'); } })
      .catch(function () { say(msg, box.dataset.msgError, 'err'); })
      .then(function () { if (btn) { btn.disabled = false; } });
  }
  function step(name) {
    box.querySelectorAll('.trstep').forEach(function (s) { s.hidden = s.dataset.step !== name; });
    box.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  var company = $('tr-company'), address = $('tr-address');
  function unlock() { company.readOnly = false; address.readOnly = false; }
  $('tr-country').addEventListener('change', function () { $('tr-other').hidden = this.value !== 'ZZ'; say($('tr-lookup-msg'), ''); unlock(); });
  $('tr-taxid').addEventListener('input', unlock);
  $('tr-lookup').addEventListener('click', function () {
    var fd = new FormData(); fd.append('country', $('tr-country').value); fd.append('tax_id', $('tr-taxid').value);
    post('lookup', fd, $('tr-lookup-msg'), this, function (r) {
      if (r.result === 'found') {
        company.value = r.name || ''; company.readOnly = !!r.name;
        address.value = r.address || ''; address.readOnly = !!r.address;
        say($('tr-lookup-msg'), '✔ ' + (r.message || ''), 'ok');
      } else { unlock(); say($('tr-lookup-msg'), r.message || '', 'warn'); }
    });
  });
  $('trForm').addEventListener('submit', function (e) {
    e.preventDefault();
    post('request', new FormData(this), $('tr-msg'), this.querySelector('button[type=submit]'), function (r) {
      $('tr-token').value = r.token; say($('tr-code-intro'), r.message, '', true); step('code'); $('tr-code').focus();
    });
    if (window.turnstile) { try { window.turnstile.reset(); } catch (x) { } }
  });
  $('trCodeForm').addEventListener('submit', function (e) {
    e.preventDefault();
    post('verify', new FormData(this), $('tr-code-msg'), this.querySelector('button[type=submit]'), function (r) {
      say($('tr-done-msg'), r.message, '', true); step('done'); window.drLead();
    });
  });
  $('tr-resend').addEventListener('click', function () {
    var fd = new FormData(); fd.append('token', $('tr-token').value);
    post('resend', fd, $('tr-code-msg'), this, function (r) { say($('tr-code-msg'), r.message, 'ok', true); });
  });
})();

/* price currency (helpers currency_switcher + currency_span): the amounts change in place, the choice is remembered on the
   server (dr_cur cookie) for the next pages; if saving fails, the plain ?cur= link reloads the page as before */
(function () {
  if (!document.querySelector('.curs[data-url]') || !window.fetch || !window.FormData) { return; }
  function show(cur, eff) {
    document.querySelectorAll('.cv').forEach(function (el) {
      var t = el.getAttribute('data-' + cur.toLowerCase());
      if (t !== null) { el.textContent = t; }
    });
    document.querySelectorAll('.curs a[data-cur]').forEach(function (a) {
      if (a.getAttribute('data-cur') === eff) { a.setAttribute('aria-current', 'true'); } else { a.removeAttribute('aria-current'); }
    });
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('.curs a[data-cur]') : null;
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button) { return; }
    var box = a.closest('.curs'), cur = a.getAttribute('data-cur'), eff = a.getAttribute('data-eff') || cur;
    e.preventDefault();
    if (a.getAttribute('aria-current') === 'true') { return; }
    show(cur, eff);
    var body = new FormData(); body.append('cur', cur);
    fetch(box.getAttribute('data-url'), { method: 'POST', body: body, headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (r) { if (!r || r.status !== 'success') { location.href = a.href; } })
      .catch(function () { location.href = a.href; });
  });
})();
