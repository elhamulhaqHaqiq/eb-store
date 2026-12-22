(function () {
  'use strict';
  var cfg = {};
  try { cfg = JSON.parse(document.getElementById('app-config').textContent); } catch (e) {}
  var T = cfg.i18n || {};
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var url = function (p) { return (cfg.base || '') + '/' + String(p).replace(/^\//, ''); };
  var fa = cfg.lang === 'fa';
  var digits = function (s) { return fa ? String(s).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }) : String(s); };

  function toast(msg, type) {
    var box = $('#toasts'); if (!box) return;
    var t = document.createElement('div');
    t.className = 'toast' + (type === 'err' ? ' err' : '');
    t.setAttribute('role', 'status');
    t.innerHTML = '<svg class="ic" aria-hidden="true"><use href="#i-' + (type === 'err' ? 'bell' : 'check') + '"/></svg>';
    var s = document.createElement('span'); s.textContent = msg; t.appendChild(s);
    box.appendChild(t);
    setTimeout(function () { t.style.transition = 'opacity .3s'; t.style.opacity = '0'; setTimeout(function () { t.remove(); }, 320); }, 2800);
  }

  function post(path, data) {
    var fd = data instanceof FormData ? data : (function () { var f = new FormData(); Object.keys(data || {}).forEach(function (k) { f.append(k, data[k]); }); return f; })();
    return fetch(url(path), { method: 'POST', body: fd, credentials: 'same-origin',
      headers: { 'X-CSRF-Token': cfg.csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { j._status = r.status; return j; }); });
  }

  function setCount(n) {
    $$('[data-cart-count]').forEach(function (b) { b.textContent = digits(n); b.hidden = !n; b.animate && b.animate([{ transform: 'scale(1.5)' }, { transform: 'scale(1)' }], { duration: 250 }); });
  }

  // ---------- add to cart ----------
  function addToCart(id, qty, btn) {
    if (btn) btn.disabled = true;
    return post('cart/add', { product_id: id, qty: qty || 1 }).then(function (r) {
      if (btn) { btn.disabled = false; btn.classList.add('ok'); setTimeout(function () { btn.classList.remove('ok'); }, 900); }
      if (r.ok) { setCount(r.count); toast(r.message || T.added); }
      else toast(r.message || T.error, 'err');
    }).catch(function () { if (btn) btn.disabled = false; toast(T.error, 'err'); });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-add]');
    if (b) { e.preventDefault(); var q = $('.buy-box input[name=qty]'); addToCart(b.getAttribute('data-add'), b.closest('.pcard') ? 1 : (q ? q.value : 1), b); }
  });
  $$('[data-add-form]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (e.submitter && e.submitter.name === 'buy_now') return;
      e.preventDefault();
      addToCart(f.product_id.value, f.qty.value, f.querySelector('.btn-dark'));
    });
  });

  // ---------- wishlist ----------
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-wish]'); if (!b) return;
    e.preventDefault();
    var id = b.getAttribute('data-wish');
    post('wishlist/toggle', { product_id: id }).then(function (r) {
      if (r._status === 401) { location.href = r.login || url('login'); return; }
      if (!r.ok) { toast(T.error, 'err'); return; }
      $$('[data-wish="' + id + '"]').forEach(function (x) { x.classList.toggle('on', r.active); x.setAttribute('aria-pressed', r.active ? 'true' : 'false'); });
      toast(r.message);
    });
  });

  // ---------- quantity steppers ----------
  var cartForm = $('[data-cart-form]'), cartTimer;
  $$('[data-qty]').forEach(function (box) {
    var input = $('input', box);
    $$('button', box).forEach(function (btn) {
      btn.addEventListener('click', function () {
        var v = (parseInt(input.value, 10) || 1) + parseInt(btn.getAttribute('data-q'), 10);
        var min = parseInt(input.min, 10) || 1, max = parseInt(input.max, 10) || 99;
        input.value = Math.max(min, Math.min(max, v));
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
  });
  if (cartForm) cartForm.addEventListener('change', function (e) {
    if (e.target.type !== 'number') return;
    clearTimeout(cartTimer); cartTimer = setTimeout(function () { cartForm.submit(); }, 500);
  });

  // ---------- gallery / share ----------
  $$('[data-gallery] .g-thumbs button').forEach(function (b) {
    b.addEventListener('click', function () {
      $('#g-main').src = b.getAttribute('data-src');
      $$('.g-thumbs button').forEach(function (x) { x.classList.toggle('on', x === b); });
    });
  });
  var sh = $('[data-share]');
  if (sh) sh.addEventListener('click', function () {
    var data = { title: sh.getAttribute('data-title'), url: location.href };
    if (navigator.share) navigator.share(data).catch(function () {});
    else if (navigator.clipboard) navigator.clipboard.writeText(location.href).then(function () { toast(T.copied); });
  });

  // ---------- drawer ----------
  var drawer = $('#drawer');
  $$('[data-drawer-open]').forEach(function (b) { b.addEventListener('click', function () { drawer.hidden = false; document.body.style.overflow = 'hidden'; }); });
  $$('[data-drawer-close]').forEach(function (b) { b.addEventListener('click', function () { drawer.hidden = true; document.body.style.overflow = ''; }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && drawer && !drawer.hidden) { drawer.hidden = true; document.body.style.overflow = ''; } });
  document.addEventListener('click', function (e) { $$('details.dd[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); }); });

  // ---------- live search ----------
  var q = $('#q'), box = $('#suggest'), st, ctl, hl = -1;
  function closeBox() { if (box) { box.hidden = true; box.innerHTML = ''; hl = -1; } }
  if (q && box) {
    q.addEventListener('input', function () {
      clearTimeout(st);
      var v = q.value.trim();
      if (v.length < 2) { closeBox(); return; }
      st = setTimeout(function () {
        if (ctl) ctl.abort();
        ctl = window.AbortController ? new AbortController() : null;
        fetch(url('search/suggest?q=' + encodeURIComponent(v)), { signal: ctl && ctl.signal, headers: { Accept: 'application/json' } })
          .then(function (r) { return r.json(); }).then(function (d) {
            box.innerHTML = '';
            if (!d.items.length) { var n = document.createElement('div'); n.className = 'muted'; n.style.padding = '12px'; n.textContent = T.noResults; box.appendChild(n); }
            d.items.forEach(function (it) {
              var a = document.createElement('a'); a.href = it.url;
              var im = document.createElement('img'); im.src = it.image; im.alt = ''; im.width = 44; im.height = 44;
              var s = document.createElement('span'); var b = document.createElement('b'); b.textContent = it.name;
              var sm = document.createElement('small'); sm.textContent = it.price; s.appendChild(b); s.appendChild(sm);
              a.appendChild(im); a.appendChild(s); box.appendChild(a);
            });
            if (d.items.length) { var all = document.createElement('a'); all.className = 'all'; all.href = d.all; all.textContent = T.all; box.appendChild(all); }
            box.hidden = false; hl = -1;
          }).catch(function () {});
      }, 220);
    });
    q.addEventListener('keydown', function (e) {
      var links = $$('a', box); if (box.hidden || !links.length) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault(); hl = (hl + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
        links.forEach(function (l, i) { l.classList.toggle('hl', i === hl); });
      } else if (e.key === 'Enter' && hl > -1) { e.preventDefault(); location.href = links[hl].href; }
      else if (e.key === 'Escape') closeBox();
    });
    document.addEventListener('click', function (e) { if (!box.contains(e.target) && e.target !== q) closeBox(); });
  }

  // ---------- filters ----------
  $$('[data-autosubmit]').forEach(function (el) { el.addEventListener('change', function () { el.form.submit(); }); });

  // ---------- confirm ----------
  document.addEventListener('submit', function (e) {
    var m = e.target.getAttribute('data-confirm');
    if (m && !window.confirm(m)) e.preventDefault();
  });

  // ---------- passwords ----------
  $$('[data-pw-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = b.parentNode.querySelector('input'); var show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      b.querySelector('use').setAttribute('href', '#i-' + (show ? 'eye-off' : 'eye'));
    });
  });
  var pw = $('[data-pw]'), meter = $('[data-meter]');
  if (pw && meter) {
    var lbl = $('[data-meter-label]'), rules = { len: $('[data-rule=len]'), mix: $('[data-rule=mix]') }, pw2 = $('[data-pw2]'), match = $('[data-match]');
    var score = function (v) {
      var s = 0; if (v.length >= 8) s++; if (/[A-Za-z\u0600-\u06FF]/.test(v) && /\d/.test(v)) s++; if (v.length >= 12) s++; if (/[^A-Za-z0-9\u0600-\u06FF]/.test(v) && /[A-Z]/.test(v)) s++;
      return v ? Math.max(1, s) : 0;
    };
    var check = function () {
      var v = pw.value, s = score(v);
      meter.setAttribute('data-level', s);
      if (lbl && v) lbl.textContent = (T.strength || [])[Math.max(0, s - 1)] || '';
      if (rules.len) rules.len.classList.toggle('ok', v.length >= 8);
      if (rules.mix) rules.mix.classList.toggle('ok', /[A-Za-z\u0600-\u06FF]/.test(v) && /\d/.test(v));
      if (pw2 && match) match.hidden = !pw2.value || pw2.value === v;
    };
    pw.addEventListener('input', check); if (pw2) pw2.addEventListener('input', check);
  }
  var reg = $('[data-register]');
  if (reg) reg.addEventListener('submit', function (e) {
    if (!reg.checkValidity()) { e.preventDefault(); reg.reportValidity(); return; }
    if (reg.password.value !== reg.password_confirm.value) { e.preventDefault(); reg.password_confirm.focus(); var m = $('[data-match]'); if (m) m.hidden = false; }
  });

  // ---------- checkout ----------
  var co = $('[data-checkout]');
  if (co) {
    var data = JSON.parse($('#ship-data').textContent);
    var prov = $('[data-province]', co), shipV = $('[data-ship-val]', co), totV = $('[data-total-val]', co), etaRow = $('[data-eta-row]', co), etaV = $('[data-eta-val]', co);
    var bank = $('[data-bank-note]', co);
    var update = function () {
      var pay = (co.querySelector('input[name=payment_method]:checked') || {}).value, z = data.zones[prov.value];
      if (pay === 'pickup') { shipV.textContent = data.free; totV.textContent = data.base; etaRow.hidden = true; }
      else if (z) { shipV.textContent = z.ship; totV.textContent = z.total; etaV.textContent = z.eta ? digits(z.eta) + ' ' + (fa ? 'روز' : 'days') : ''; etaRow.hidden = !z.eta; }
      if (bank) bank.hidden = pay !== 'bank_transfer';
    };
    prov.addEventListener('change', update);
    $$('input[name=payment_method]', co).forEach(function (r) { r.addEventListener('change', update); });
    $$('[data-addr]', co).forEach(function (b) {
      b.addEventListener('click', function () {
        var a = JSON.parse(b.getAttribute('data-addr'));
        co.recipient_name.value = a.n; co.phone.value = a.p; co.province.value = a.pr; co.city.value = a.c; co.address_line.value = a.a;
        $$('[data-addr]', co).forEach(function (x) { x.classList.toggle('on', x === b); }); update();
      });
    });
    co.addEventListener('submit', function (e) { if (!co.checkValidity()) { e.preventDefault(); co.reportValidity(); } });
    update();
  }

  // ---------- currency converter ----------
  var cv = $('[data-converter]');
  if (cv) {
    var rates = JSON.parse($('[data-conv-rates]', cv).textContent), amt = $('[data-conv-amount]', cv), f = $('[data-conv-from]', cv), t = $('[data-conv-to]', cv), out = $('[data-conv-out]', cv);
    var run = function () {
      var a = parseFloat(amt.value); if (!(a >= 0)) { out.textContent = '—'; return; }
      var r = a * rates[f.value] / rates[t.value];
      var dec = t.value === 'AFN' || r >= 100 ? 0 : 2;
      out.textContent = new Intl.NumberFormat(fa ? 'fa-AF' : 'en', { maximumFractionDigits: dec, minimumFractionDigits: dec }).format(r) + ' ' + t.value;
    };
    [amt, f, t].forEach(function (x) { x.addEventListener('input', run); x.addEventListener('change', run); }); run();
  }

  // ---------- PWA ----------
  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
    navigator.serviceWorker.register(url('sw.js')).catch(function () {});
  }
  var ob = $('#offline-banner');
  if (ob) { var sync = function () { ob.hidden = navigator.onLine; }; window.addEventListener('online', sync); window.addEventListener('offline', sync); sync(); }
})();
