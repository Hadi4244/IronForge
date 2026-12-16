/* IronForge storefront scripts: mobile menu, favourites, gallery, quantity buttons, payment box, form validation */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* mobile menu */
  var burger = $('.burger');
  if (burger) burger.addEventListener('click', function () { $('nav').classList.toggle('open'); });

  /* dismiss server messages */
  document.addEventListener('click', function (e) {
    if (e.target.classList && e.target.classList.contains('alert-close')) e.target.parentNode.remove();
  });

  /* favourites (kept in the browser, like Assignment 1) */
  function favs() { try { return JSON.parse(localStorage.getItem('if_wish') || '[]'); } catch (e) { return []; } }
  function saveFavs(a) { try { localStorage.setItem('if_wish', JSON.stringify(a)); } catch (e) {} }
  var wish = favs();
  $$('[data-fav]').forEach(function (b) { if (wish.indexOf(+b.dataset.fav) > -1) b.classList.add('on'); });
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-fav]') : null;
    if (!b) return;
    var id = +b.dataset.fav, w = favs(), i = w.indexOf(id);
    if (i > -1) w.splice(i, 1); else w.push(id);
    saveFavs(w);
    $$('[data-fav="' + id + '"]').forEach(function (x) { x.classList.toggle('on', i === -1); });
  });

  /* product gallery thumbnails */
  var thumbs = $('.thumbs');
  if (thumbs) thumbs.addEventListener('click', function (e) {
    var im = e.target.closest('img'); if (!im) return;
    $$('.thumbs img').forEach(function (x) { x.classList.remove('on'); });
    im.classList.add('on');
    $('#big').src = im.src;
  });

  /* quantity - / + buttons */
  $$('[data-step]').forEach(function (b) {
    b.addEventListener('click', function () {
      var inp = document.getElementById(b.dataset.for); if (!inp) return;
      var min = +inp.min || 1, max = +inp.max || 10, v = (+inp.value || min) + (+b.dataset.step);
      inp.value = Math.max(min, Math.min(max, v));
    });
  });

  /* checkout: show card fields only for card payments */
  var cardbox = $('#cardbox');
  if (cardbox) {
    var syncPay = function () {
      var c = $('[name=pay]:checked');
      cardbox.style.display = c && c.value === 'Card' ? 'block' : 'none';
      $$('.pay label').forEach(function (l) { l.classList.toggle('on', !!l.querySelector(':checked')); });
    };
    $$('[name=pay]').forEach(function (r) { r.addEventListener('change', syncPay); });
    syncPay();
  }

  /* billing address is only needed when different from shipping */
  var same = $('[name=same]');
  if (same) {
    var bill = function () { $('.billing').style.display = same.checked ? 'none' : 'block'; };
    same.addEventListener('change', bill); bill();
  }

  /* inline form validation (the server validates again) */
  $$('form[data-validate]').forEach(function (form) {
    function setErr(field, msg) {
      var wrap = field.closest('.f'); if (!wrap) return;
      var err = wrap.querySelector('.err');
      if (!err) { err = document.createElement('span'); err.className = 'err'; wrap.appendChild(err); }
      err.textContent = msg; wrap.classList.toggle('bad', !!msg);
    }
    function check(field) {
      if (!field.willValidate || field.type === 'hidden' || field.offsetParent === null) { setErr(field, ''); return true; }
      var msg = '';
      var match = field.getAttribute('data-match');
      if (match) { var o = form.querySelector('[name="' + match + '"]'); if (o && field.value !== o.value) msg = 'Passwords do not match.'; }
      if (!msg && !field.checkValidity()) msg = field.getAttribute('data-msg') || field.validationMessage;
      setErr(field, msg); return !msg;
    }
    form.addEventListener('submit', function (e) {
      var ok = true, first = null;
      $$('input, select, textarea', form).forEach(function (f) { if (f.type === 'radio' && f !== form.querySelector('[name="' + f.name + '"]')) return; if (!check(f)) { ok = false; if (!first) first = f; } });
      if (!ok) { e.preventDefault(); first.focus(); }
    });
    $$('input, select, textarea', form).forEach(function (f) { f.addEventListener('blur', function () { if (f.value !== '') check(f); }); });
  });
})();
