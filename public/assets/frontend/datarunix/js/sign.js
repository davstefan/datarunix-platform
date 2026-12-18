/* Document signing page: signature pad (pointer events), code request, signing. Plain JS. Same endpoints and fields as before. */
(function () {
  'use strict';
  var form = document.getElementById('signForm');
  var canvas = document.getElementById('signPad');
  if (!form || !canvas) return;
  var base = form.getAttribute('data-base');
  var T = {
    needName: form.getAttribute('data-msg-name'), needAccept: form.getAttribute('data-msg-accept'),
    needSignature: form.getAttribute('data-msg-signature'), needCode: form.getAttribute('data-msg-code'),
    error: form.getAttribute('data-msg-error'), signing: form.getAttribute('data-msg-signing')
  };

  // ---- signature pad: mouse, pen or finger, smooth strokes, transparent background
  var wrap = document.getElementById('signPadWrap'), hint = document.getElementById('signPadHint');
  var ctx = canvas.getContext('2d'), drawing = false, empty = true, last = null, lastMid = null;

  function resize() {
    var ratio = Math.max(window.devicePixelRatio || 1, 1), data = empty ? null : canvas.toDataURL();
    canvas.width = canvas.offsetWidth * ratio;
    canvas.height = canvas.offsetHeight * ratio;
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#0f1f5c'; ctx.lineWidth = 2.4;
    if (data) {
      var img = new Image();
      img.onload = function () { ctx.drawImage(img, 0, 0, canvas.offsetWidth, canvas.offsetHeight); };
      img.src = data;
    }
  }
  function point(e) { var r = canvas.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; }

  canvas.addEventListener('pointerdown', function (e) {
    e.preventDefault();
    canvas.setPointerCapture(e.pointerId);
    drawing = true; last = point(e); lastMid = last;
    ctx.beginPath(); ctx.arc(last.x, last.y, ctx.lineWidth / 2, 0, Math.PI * 2);
    ctx.fillStyle = ctx.strokeStyle; ctx.fill();
    if (empty) { empty = false; hint.style.display = 'none'; wrap.classList.add('signed'); }
  });
  canvas.addEventListener('pointermove', function (e) {
    if (!drawing) return;
    e.preventDefault();
    var p = point(e), mid = { x: (last.x + p.x) / 2, y: (last.y + p.y) / 2 };
    ctx.beginPath(); ctx.moveTo(lastMid.x, lastMid.y);
    ctx.quadraticCurveTo(last.x, last.y, mid.x, mid.y); ctx.stroke();
    last = p; lastMid = mid;
  });
  ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (ev) {
    canvas.addEventListener(ev, function () { drawing = false; });
  });
  document.getElementById('signPadClear').addEventListener('click', function () {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    empty = true; hint.style.display = ''; wrap.classList.remove('signed');
  });
  window.addEventListener('resize', resize);
  resize();

  // the signature cut to what was drawn (so it fills its place in the documents)
  function signaturePng() {
    var w = canvas.width, h = canvas.height, px = ctx.getImageData(0, 0, w, h).data, minX = w, minY = h, maxX = -1, maxY = -1;
    for (var y = 0; y < h; y += 2) for (var x = 0; x < w; x += 2) if (px[(y * w + x) * 4 + 3] > 0) {
      if (x < minX) minX = x; if (x > maxX) maxX = x; if (y < minY) minY = y; if (y > maxY) maxY = y;
    }
    if (maxX < 0) return '';
    var pad = 12;
    minX = Math.max(0, minX - pad); minY = Math.max(0, minY - pad);
    maxX = Math.min(w - 1, maxX + pad); maxY = Math.min(h - 1, maxY + pad);
    var out = document.createElement('canvas');
    out.width = Math.max(60, maxX - minX); out.height = Math.max(30, maxY - minY);
    out.getContext('2d').drawImage(canvas, minX, minY, maxX - minX, maxY - minY, 0, 0, maxX - minX, maxY - minY);
    return out.toDataURL('image/png');
  }

  function post(url, data) {
    var body = new FormData();
    Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
    return fetch(url, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }
  // server and dictionary messages go in with textContent
  function show(el, cls, text) { el.className = (el.id === 'signMsg' ? 'fmsg ' : 'sgcm ') + cls; el.textContent = text; }

  var msg = document.getElementById('signMsg'), codeMsg = document.getElementById('signCodeMsg');
  var sendBtn = document.getElementById('signSendCode');
  sendBtn.addEventListener('click', function () {
    sendBtn.disabled = true;
    post(base + '/code', {}).then(function (r) {
      show(codeMsg, r.status === 'success' ? 'ok' : 'err', r.message);
      if (r.status === 'success') document.getElementById('signCode').focus();
      setTimeout(function () { sendBtn.disabled = false; }, 60000);
    }).catch(function () {
      show(codeMsg, 'err', T.error);
      sendBtn.disabled = false;
    });
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var f = form.elements, name = f['name'].value.trim(), code = f['code'].value.replace(/\D/g, '');
    if (name.length < 3) return show(msg, 'err', T.needName);
    if (!f['accept'].checked) return show(msg, 'err', T.needAccept);
    if (empty) return show(msg, 'err', T.needSignature);
    if (code.length !== 6) return show(msg, 'err', T.needCode);
    var btn = document.getElementById('signSubmit'), label = btn.textContent;
    btn.disabled = true; btn.textContent = T.signing;
    msg.className = 'fmsg'; msg.textContent = '';
    post(base + '/sign', { name: name, 'function': f['function'].value.trim(), accept: '1', code: code, signature: signaturePng() })
      .then(function (r) {
        if (r.status === 'success') {
          document.getElementById('signCard').hidden = true;
          document.getElementById('signDone').hidden = false;
          window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
          show(msg, 'err', r.message); btn.disabled = false; btn.textContent = label;
        }
      })
      .catch(function () { show(msg, 'err', T.error); btn.disabled = false; btn.textContent = label; });
  });
})();
