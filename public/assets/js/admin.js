(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // off-canvas sidebar
  var sb = $('#sidebar'), bd = $('.sb-backdrop');
  function toggle(open) { sb.classList.toggle('open', open); bd.classList.toggle('open', open); }
  $$('[data-sb-open]').forEach(function (b) { b.addEventListener('click', function () { toggle(true); }); });
  $$('[data-sb-close]').forEach(function (b) { b.addEventListener('click', function () { toggle(false); }); });

  // confirm dialogs (forms and buttons)
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm') || (e.submitter && e.submitter.getAttribute('data-confirm'));
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  // AFN preview next to the USD price input
  var form = $('[data-usd-rate]');
  if (form) {
    var rate = parseFloat(form.getAttribute('data-usd-rate')) || 0, inp = $('[data-price-input]', form), out = $('[data-afn-preview]', form);
    var upd = function () { var v = parseFloat(inp.value); out.textContent = v > 0 ? '≈ ' + Math.round(v * rate).toLocaleString() + ' AFN' : ''; };
    if (inp && out) { inp.addEventListener('input', upd); upd(); }
  }

  // image previews + drag state
  var dz = $('[data-dropzone]');
  if (dz) {
    var fi = $('input[type=file]', dz), pv = $('[data-previews]', dz);
    fi.addEventListener('change', function () {
      pv.innerHTML = '';
      Array.prototype.forEach.call(fi.files, function (f) {
        if (!/^image\//.test(f.type)) return;
        var img = document.createElement('img'); img.src = URL.createObjectURL(f); img.alt = ''; pv.appendChild(img);
      });
    });
    ['dragenter', 'dragover'].forEach(function (ev) { dz.addEventListener(ev, function () { dz.classList.add('drag'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { dz.addEventListener(ev, function () { dz.classList.remove('drag'); }); });
  }

  // role presets → permission checkboxes
  var rf = $('[data-roles]');
  if (rf) {
    var roles = JSON.parse(rf.getAttribute('data-roles')), sel = $('[data-role-select]', rf);
    var apply = function () {
      var set = roles[sel.value] || [];
      $$('input[name="perms[]"]', rf).forEach(function (c) { if (!c.disabled) c.checked = set.indexOf(c.value) !== -1; });
    };
    sel.addEventListener('change', apply);
  }
})();
