/*
 * A2A Application Form - Education Details (step two), Dec 2026.
 * Loaded by application/views/site/applicant_educaion_info.php.
 *
 * Same rules as A2a_application_validator::validateEducation() on the server:
 *  - rows marked required must be complete; an optional row, once started,
 *    must be complete too;
 *  - country chosen; board / institute / subjects 2-100 characters of
 *    letters, digits and . , & ( ) ' / : -;
 *  - year between the limits, and not earlier than the previous level;
 *  - percentage / grade max 15 characters; a number cannot exceed 100.
 * Errors show under the field and in a list at the top; nothing is cleared.
 * Every keystroke is kept in this browser so a refresh does not lose it;
 * only "Next" writes to the application (after the server checks again).
 */
(function ($) {
  'use strict';
  var form = document.getElementById('form-process-education-info');
  if (!form || form.getAttribute('data-a2a-ready')) { return; }
  form.setAttribute('data-a2a-ready', '1');
  form.noValidate = true;

  var cfg = window.A2A_EDUFORM || {};
  var KEY = 'a2a_eduform_' + (cfg.uid || '');
  var MIN_Y = cfg.minYear || 1950, MAX_Y = cfg.maxYear || new Date().getFullYear();
  var TEXT = /^[\p{L}\p{N} .,&()'\/:-]{2,100}$/u;
  var GRADE = /^[A-Za-z0-9 .+%\/-]{1,15}$/;
  var NAMES = { country: 'country', board: 'exam board', institute: 'institute / school', subjects: 'subjects', year: 'year', percentage: 'percentage / grade' };
  var ORDER = ['country', 'board', 'institute', 'subjects', 'year', 'percentage'];

  function fire(el, type) { el.dispatchEvent(new Event(type, { bubbles: true })); }
  function val(el) { return el ? $.trim(String(el.value || '').replace(/\s+/g, ' ')) : ''; }
  function errBox(el) {
    var box = el.parentNode.querySelector('.apf-err');
    if (!box) { box = document.createElement('div'); box.className = 'apf-err'; box.setAttribute('aria-live', 'polite'); el.parentNode.appendChild(box); }
    return box;
  }
  function show(el, msg) {
    errBox(el).textContent = msg || '';
    $(el).toggleClass('apf-invalid', !!msg).attr('aria-invalid', msg ? 'true' : 'false');
  }

  /* -------- checks -------- */
  var cards = [].slice.call(form.querySelectorAll('.edu-card'));
  function fieldsOf(card) {
    var f = {};
    ORDER.forEach(function (k) { f[k] = card.querySelector('[data-f="' + k + '"]'); });
    return f;
  }
  function checkAll(onlyCard) {
    var errs = [], prevYear = 0, prevLabel = '';
    cards.forEach(function (card) {
      var f = fieldsOf(card), label = card.getAttribute('data-label');
      var required = card.getAttribute('data-required') === '1';
      var any = ORDER.some(function (k) { return val(f[k]) !== ''; });
      var check = !onlyCard || onlyCard === card;
      if (!required && !any) {
        if (check) { ORDER.forEach(function (k) { show(f[k], ''); }); }
        return;
      }
      var rowOk = true;
      ORDER.forEach(function (k) {
        var v = val(f[k]), msg = '';
        if (v === '') { msg = 'Please fill in the ' + NAMES[k] + '.'; }
        else if ((k === 'board' || k === 'institute' || k === 'subjects') && !TEXT.test(v)) {
          msg = 'Use letters, digits, spaces and . , & ( ) \' / : - only (2 to 100 characters).';
        } else if (k === 'year') {
          var y = parseInt(v, 10);
          if (!/^\d{4}$/.test(v) || y < MIN_Y || y > MAX_Y) { msg = 'Year must be between ' + MIN_Y + ' and ' + MAX_Y + '.'; }
          else if (prevYear && y < prevYear) { msg = 'Cannot be earlier than ' + prevLabel + ' (' + prevYear + ').'; }
        } else if (k === 'percentage') {
          var m = /^(\d{1,3}(?:\.\d{1,2})?)\s*%?$/.exec(v);
          if (!GRADE.test(v)) { msg = 'Use letters, digits and . + % / - only (max 15 characters).'; }
          else if (m && parseFloat(m[1]) > 100) { msg = 'Percentage cannot be more than 100.'; }
        }
        if (check) { show(f[k], msg); }
        if (msg) { rowOk = false; errs.push({ el: f[k], msg: label + ': ' + msg }); }
      });
      if (rowOk) { prevYear = parseInt(val(f.year), 10); prevLabel = label; }
    });
    return errs;
  }

  /* -------- summary at the top -------- */
  var summary = document.createElement('div');
  summary.className = 'apf-summary'; summary.setAttribute('role', 'alert'); summary.setAttribute('tabindex', '-1');
  summary.style.display = 'none';
  form.insertBefore(summary, form.firstChild);
  function showSummary(title, items, extra) {
    var html = '<strong>' + title + '</strong>';
    if (items.length) {
      html += '<ul>' + items.map(function (x, i) { return '<li><a href="#" data-i="' + i + '">' + $('<i>').text(x.msg).html() + '</a></li>'; }).join('') + '</ul>';
    }
    summary.innerHTML = html;
    if (extra) { var p = document.createElement('div'); p.textContent = extra; summary.appendChild(p); }
    summary._items = items; summary.style.display = 'block';
    summary.scrollIntoView({ block: 'start' }); summary.focus();
  }
  $(summary).on('click', 'a[data-i]', function (ev) {
    ev.preventDefault();
    var x = summary._items[+$(this).attr('data-i')];
    if (x) { x.el.scrollIntoView({ block: 'center' }); x.el.focus(); }
  });
  window.a2aEduformServerError = function (msg, list) {
    var items = (list && list.length ? list : [msg || 'Something went wrong.']).map(function (m) { return { el: form, msg: m }; });
    showSummary('Not saved. Please correct the following:', items, 'Your answers are kept on this page.');
  };

  /* -------- live checks -------- */
  $(form).on('change blur', 'input,select', function () {
    var card = $(this).closest('.edu-card')[0];
    if (card && (this.value !== '' || $(this).hasClass('apf-invalid'))) { checkAll(card); }
  });
  $(form).on('input', 'input', function () {
    if ($(this).hasClass('apf-invalid')) { checkAll($(this).closest('.edu-card')[0]); }
  });
  // Before custom.js sends the form (capture phase runs first)
  document.addEventListener('submit', function (ev) {
    if (ev.target !== form) { return; }
    var errs = checkAll(null);
    if (errs.length) {
      ev.preventDefault(); ev.stopImmediatePropagation();
      showSummary('Please correct ' + errs.length + (errs.length === 1 ? ' item' : ' items') + ' before you continue:', errs);
      return;
    }
    summary.style.display = 'none';
    save();
  }, true);

  /* -------- auto-save in this browser -------- */
  var ready = false;
  function store() { try { return window.localStorage; } catch (e) { return null; } }
  function save() {
    if (!ready) { return; }
    var s = store(); if (!s) { return; }
    var data = {};
    [].forEach.call(form.querySelectorAll('[data-f]'), function (el) { data[el.name] = el.value; });
    try { s.setItem(KEY, JSON.stringify({ at: new Date().toISOString(), data: data })); } catch (e) {}
    var t = new Date(), p = function (n) { return (n < 10 ? '0' : '') + n; };
    $('#eduSaved').text('Saved in this browser at ' + p(t.getHours()) + ':' + p(t.getMinutes()) + ':' + p(t.getSeconds()) + '. Press Next to save to your application.');
  }
  window.a2aEduformSaved = function () {
    var s = store(); try { if (s) { s.removeItem(KEY); } } catch (e) {}
    $('#eduSaved').text('Saved to your application.');
  };
  $(form).on('input change', '[data-f]', save);
  $(window).on('pagehide beforeunload', save);

  (function restore() {
    var s = store(), d = null;
    try { var raw = s ? s.getItem(KEY) : null; d = raw ? JSON.parse(raw) : null; } catch (e) { d = null; }
    if (d && d.data) {
      var changed = 0;
      Object.keys(d.data).forEach(function (n) {
        var el = form.querySelector('[data-f][name="' + n.replace(/"/g, '\\"') + '"]');
        if (!el || el.value === d.data[n]) { return; }
        if (el.tagName === 'SELECT' && !$(el).find('option').filter(function () { return this.value === d.data[n]; }).length) { return; }
        el.value = d.data[n]; fire(el, 'change'); changed++;
      });
      if (changed) {
        var b = document.createElement('div'); b.className = 'apf-restored';
        b.textContent = 'Answers you typed on ' + new Date(d.at).toLocaleString() + ' but had not yet saved have been filled in again. Check them and press Next to save.';
        form.insertBefore(b, summary.nextSibling);
      }
    }
    ready = true;
  })();
})(jQuery);
