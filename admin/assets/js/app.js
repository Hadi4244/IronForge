/* Admin panel scripts: menu, confirmations, validation, image preview, charts */
(function () {
  'use strict';

  /* ---------- Mobile menu ---------- */
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('overlay');
  var menuBtn = document.getElementById('menuBtn');
  function toggleMenu(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('open', open);
    if (overlay) overlay.classList.toggle('show', open);
  }
  if (menuBtn) menuBtn.addEventListener('click', function () { toggleMenu(!sidebar.classList.contains('open')); });
  if (overlay) overlay.addEventListener('click', function () { toggleMenu(false); });

  /* ---------- Alerts ---------- */
  document.addEventListener('click', function (e) {
    if (e.target.classList.contains('alert-close')) e.target.parentNode.remove();
  });

  /* ---------- Confirmation dialogs ---------- */
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
    });
  });
  // data-confirm-select="value|message": ask only when the select in the form has that value
  document.querySelectorAll('[data-confirm-select]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      var parts = btn.getAttribute('data-confirm-select').split('|');
      var sel = btn.form && btn.form.querySelector('select[name="status"]');
      if (sel && sel.value === parts[0] && !window.confirm(parts[1])) e.preventDefault();
    });
  });

  /* ---------- Show / hide password ---------- */
  document.querySelectorAll('.pw-toggle').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = document.getElementById(b.getAttribute('data-target'));
      var show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      b.textContent = show ? 'Hide' : 'Show';
    });
  });

  /* ---------- Client-side form validation ---------- */
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    function setError(field, msg) {
      var wrap = field.closest('.field');
      if (!wrap) return;
      var err = wrap.querySelector('.err');
      if (!err) { err = document.createElement('small'); err.className = 'err'; wrap.appendChild(err); }
      err.textContent = msg;
      wrap.classList.toggle('has-error', !!msg);
    }
    function check(field) {
      if (!field.willValidate) return true;
      var msg = '';
      if (field.name === 'confirm_password') {
        var np = form.querySelector('[name="new_password"]');
        if (np && field.value !== np.value) msg = 'Passwords do not match.';
      }
      if (!msg && !field.checkValidity()) msg = field.validationMessage;
      setError(field, msg);
      return !msg;
    }
    form.addEventListener('submit', function (e) {
      var ok = true, first = null;
      form.querySelectorAll('input, select, textarea').forEach(function (f) {
        if (!check(f)) { ok = false; if (!first) first = f; }
      });
      if (!ok) { e.preventDefault(); first.focus(); }
    });
    form.querySelectorAll('input, select, textarea').forEach(function (f) {
      f.addEventListener('blur', function () { if (f.value !== '') check(f); });
    });
  });

  /* ---------- Image preview (product form) ---------- */
  var imgInput = document.getElementById('image');
  var imgPrev = document.getElementById('imgPreview');
  if (imgInput && imgPrev) {
    imgInput.addEventListener('change', function () {
      var f = imgInput.files[0];
      if (!f) return;
      if (f.size > 2 * 1024 * 1024) { alert('Image is larger than 2 MB. Please choose a smaller file.'); imgInput.value = ''; return; }
      imgPrev.src = URL.createObjectURL(f);
    });
  }

  /* ---------- Charts (no external libraries) ---------- */
  var COLORS = ['#2e3d50', '#ffb300', '#c62828', '#1b7a3d', '#2e5c8a', '#8e24aa', '#00897b', '#6d4c41'];
  var STATUS_COLORS = { Pending: '#ffb300', Processing: '#2e5c8a', Shipped: '#8e24aa', Delivered: '#1b7a3d', Cancelled: '#c62828' };

  function fmt(n, money) {
    if (!money) return String(n);
    if (n >= 1000000) return 'Rs. ' + (n / 1000000).toFixed(1) + 'M';
    if (n >= 1000) return 'Rs. ' + (n / 1000).toFixed(0) + 'K';
    return 'Rs. ' + Math.round(n);
  }
  function setup(canvas) {
    var box = canvas.parentNode, dpr = window.devicePixelRatio || 1;
    var w = box.clientWidth, h = box.clientHeight;
    canvas.width = w * dpr; canvas.height = h * dpr;
    canvas.style.width = w + 'px'; canvas.style.height = h + 'px';
    var ctx = canvas.getContext('2d');
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, w, h);
    return { ctx: ctx, w: w, h: h };
  }
  function empty(s) {
    s.ctx.fillStyle = '#94a3b8'; s.ctx.font = '14px sans-serif'; s.ctx.textAlign = 'center';
    s.ctx.fillText('No data for this period', s.w / 2, s.h / 2);
  }

  function bar(canvas, labels, values, money) {
    var s = setup(canvas), ctx = s.ctx;
    if (!values.length) return empty(s);
    var pad = { l: 56, r: 10, t: 14, b: 30 };
    var max = Math.max.apply(null, values.concat([1]));
    var step = Math.pow(10, Math.floor(Math.log10(max)));
    max = Math.ceil(max / step) * step;
    var cw = s.w - pad.l - pad.r, ch = s.h - pad.t - pad.b;
    ctx.font = '11px sans-serif'; ctx.strokeStyle = '#e2e8f0'; ctx.fillStyle = '#64748b';
    for (var i = 0; i <= 4; i++) {
      var y = pad.t + ch - (ch * i / 4);
      ctx.beginPath(); ctx.moveTo(pad.l, y); ctx.lineTo(s.w - pad.r, y); ctx.stroke();
      ctx.textAlign = 'right'; ctx.fillText(fmt(max * i / 4, money), pad.l - 6, y + 4);
    }
    var bw = cw / values.length;
    values.forEach(function (v, i) {
      var bh = ch * v / max, x = pad.l + i * bw + bw * 0.18, w = bw * 0.64;
      ctx.fillStyle = COLORS[0];
      ctx.fillRect(x, pad.t + ch - bh, w, bh);
      ctx.fillStyle = '#64748b'; ctx.textAlign = 'center';
      ctx.fillText(labels[i], x + w / 2, s.h - 10);
      if (v > 0 && bw > 52) { ctx.fillStyle = '#334155'; ctx.fillText(fmt(v, money), x + w / 2, pad.t + ch - bh - 4); }
    });
  }

  function doughnut(canvas, labels, values, money) {
    var s = setup(canvas), ctx = s.ctx;
    var total = values.reduce(function (a, b) { return a + b; }, 0);
    if (!total) return empty(s);
    var narrow = s.w < 380;
    var size = narrow ? Math.min(s.w, s.h * 0.62) : Math.min(s.h, s.w * 0.55);
    var r = size / 2 - 6;
    var cx = narrow ? s.w / 2 : r + 10, cy = narrow ? r + 6 : s.h / 2;
    var ang = -Math.PI / 2;
    values.forEach(function (v, i) {
      var a = v / total * Math.PI * 2;
      ctx.beginPath(); ctx.moveTo(cx, cy); ctx.arc(cx, cy, r, ang, ang + a); ctx.closePath();
      ctx.fillStyle = STATUS_COLORS[labels[i]] || COLORS[i % COLORS.length]; ctx.fill();
      ang += a;
    });
    ctx.beginPath(); ctx.arc(cx, cy, r * 0.58, 0, Math.PI * 2); ctx.fillStyle = '#fff'; ctx.fill();
    ctx.fillStyle = '#0f172a'; ctx.textAlign = 'center'; ctx.font = 'bold 15px sans-serif';
    ctx.fillText(money ? fmt(total, true) : total, cx, cy + 5);
    // legend
    ctx.font = '12px sans-serif'; ctx.textAlign = 'left';
    var lx = narrow ? 8 : cx + r + 24, ly = narrow ? cy + r + 20 : Math.max(16, cy - labels.length * 11);
    labels.forEach(function (l, i) {
      var col = narrow ? i % 2 : 0, row = narrow ? Math.floor(i / 2) : i;
      var x = lx + col * (s.w / 2), y = ly + row * 20;
      ctx.fillStyle = STATUS_COLORS[l] || COLORS[i % COLORS.length]; ctx.fillRect(x, y - 9, 10, 10);
      ctx.fillStyle = '#334155';
      var pct = Math.round(values[i] / total * 100);
      ctx.fillText(l + ' - ' + (money ? fmt(values[i], true) : values[i]) + ' (' + pct + '%)', x + 16, y);
    });
  }

  function drawAll() {
    document.querySelectorAll('canvas[data-chart]').forEach(function (c) {
      var labels = JSON.parse(c.getAttribute('data-labels') || '[]');
      var values = JSON.parse(c.getAttribute('data-values') || '[]');
      var money = c.getAttribute('data-money') === '1';
      (c.getAttribute('data-chart') === 'bar' ? bar : doughnut)(c, labels, values, money);
    });
  }
  if (document.querySelector('canvas[data-chart]')) {
    drawAll();
    var t; window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(drawAll, 150); });
    window.addEventListener('beforeprint', drawAll);
  }
})();
