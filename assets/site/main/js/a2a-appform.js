/*
 * A2A Application Form (step one) - browser-side helpers, Dec 2026.
 * Loaded by application/views/site/applicant_personal_info.php.
 *
 *  1. Checks every field as the applicant leaves it, and all fields before
 *     "Next", with the SAME rules the server uses
 *     (application/libraries/A2a_application_validator.php). The server
 *     still checks everything again; this only saves the applicant a trip.
 *  2. Shows errors under the field and in a list at the top - nothing on the
 *     form is ever cleared because of an error.
 *  3. Auto-saves every keystroke to this browser (localStorage) so a normal
 *     or hard refresh does not lose typed answers. Nothing reaches the
 *     database until "Next" passes every check. Files are never stored.
 *
 * Exposes window.a2aAppformServerError(msg) for custom.js to show a server
 * refusal inside the page instead of an alert().
 */
(function ($) {
  'use strict';
  var FORM_ID = 'form-process-personal-info';
  var form = document.getElementById(FORM_ID);
  if (!form || form.getAttribute('data-a2a-ready')) { return; }
  form.setAttribute('data-a2a-ready', '1');
  // Our own checks (below) replace the browser's pop-up bubbles, which stop at the first
  // problem and do not show the server's rules. The server still checks everything.
  form.noValidate = true;

  var cfg = window.A2A_APPFORM || {};
  var REF = cfg.refDate ? cfg.refDate.split('-').map(Number) : [2027, 7, 1];
  var REF_TXT = cfg.refLabel || '01 July 2027';
  var ACAD_YEAR = cfg.academicYear || '';
  var KEY = 'a2a_appform_' + (cfg.appNo || 'new') + '_' + (cfg.uid || '');
  var NEVER = /^(csrf|ci_csrf|application_no|passport_file|attach_certificate|old_passport_file|step-one-application|dob|age)$/;

  /* ---------------- rules (mirror of A2a_application_validator) ---------------- */
  var CITY = /^[\p{L} .'-]{2,50}$/u;
  var ADDR = /^[\p{L}\p{N} ,.'\/#()&:\r\n-]{5,300}$/u;
  var PIN = /^[A-Z0-9 -]{3,11}$/;
  function text(label, required, re) {
    return function (v) {
      if (v === '') { return required ? label + ' is required.' : ''; }
      return re.test(v) ? '' : label + ' contains characters that are not allowed or is too long.';
    };
  }
  function country(label, required) {
    return function (v) { return (v === '' && required) ? label + ' is required.' : ''; };
  }
  function phone(label) {
    return function (v) {
      var n = v.replace(/[\s-]+/g, '');
      if (n === '') { return ''; }
      return /^\+?[0-9]{6,15}$/.test(n) ? '' : label + ' may contain only digits (and a leading +), 6 to 15 digits.';
    };
  }
  function email(label) {
    return function (v) {
      if (v === '') { return ''; }
      return (v.length <= 100 && /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) ? '' : label + ' is not a valid email address.';
    };
  }
  function score(label, min, max, half) {
    return function (v) {
      if (v === '') { return ''; }
      if (!/^\d{1,3}(\.\d)?$/.test(v)) { return label + ' must be a number.'; }
      var f = parseFloat(v);
      if (f < min || f > max || (half ? (f * 2) % 1 !== 0 : Math.floor(f) !== f)) {
        return label + ' must be between ' + min + ' and ' + max + (half ? ' in steps of 0.5' : '') + '.';
      }
      return '';
    };
  }
  function words(s) { var m = s.match(/[\p{L}\p{N}]+(?:['’-][\p{L}\p{N}]+)*/gu); return m ? m.length : 0; }

  var RULES = {
    city: text('Place of birth (city)', true, CITY),
    birth_country: country('Country of birth', true),
    passport_issue_place: text('Place of issue', true, CITY),
    passport_issue_country: country('Passport issue country', true),
    postal_address: text('Postal address', true, ADDR),
    postal_address_city: text('Postal address city', true, CITY),
    postal_address_state: text('Postal address state', true, CITY),
    postal_address_country: country('Postal address country', true),
    postal_address_pincode: function (v) { return text('Postal code', true, PIN)(v.toUpperCase()); },
    whatsapp_number: phone('WhatsApp number'),
    father_number: phone("Father's mobile number"),
    father_email: email("Father's email"),
    mother_number: phone("Mother's mobile number"),
    mother_email: email("Mother's email"),
    guardian_name: text("Guardian's name", false, CITY),
    guardian_number: phone("Guardian's mobile number"),
    guardian_email: email("Guardian's email"),
    guardian_address: text('Address in home country', true, ADDR),
    gardiuan_address_city: text('Home-country city', false, CITY),
    gardiuan_address_state: text('Home-country state', false, CITY),
    gardiuan_address_country: country('Home country', true),
    gardiuan_address_pincode: function (v) { return text('Home-country postal code', true, PIN)(v.toUpperCase()); },
    toefl_score: score('TOEFL score', 0, 120, false),
    ielts_score: score('IELTS score', 0, 9, true),
    duolingo_score: score('Duolingo score', 10, 160, false),
    gmat_score: score('GMAT score', 200, 800, false),
    english_test_essay: function (v) {
      var n = words(v);
      if (n === 0) { return 'The English essay (item 18) is required.'; }
      if (n < 50) { return 'The English essay (item 18) must have at least 50 words (it has ' + n + ').'; }
      if (n > 500) { return 'The English essay (item 18) must not be more than 500 words (it has ' + n + ').'; }
      return '';
    },
    acedemic_year: function (v) { return (ACAD_YEAR && v !== ACAD_YEAR) ? 'Academic year must be ' + ACAD_YEAR + '.' : ''; },
    programme: function (v) { return /^\d+$/.test(v) ? '' : 'Please choose a valid Level of Course.'; },
    course_type: function (v) { return /^\d+$/.test(v) ? '' : 'Please choose a valid Course Type.'; }
  };

  /* ---------------- helpers ---------------- */
  // The dashboard loads jQuery more than once, so handlers can belong to another
  // copy of jQuery than ours; a real DOM event reaches all of them.
  function fire(el, type) { el.dispatchEvent(new Event(type, { bubbles: true })); }
  function visible(el) { return !!(el && (el.offsetWidth || el.offsetHeight || el.getClientRects().length)); }
  function fieldsNamed(n) { return [].slice.call(form.querySelectorAll('[name="' + n + '"]')); }
  // The form repeats some fields in blocks shown for different countries; use the one on screen
  function liveField(n) {
    var list = fieldsNamed(n), i;
    for (i = 0; i < list.length; i++) { if (visible(list[i]) && !list[i].disabled) { return list[i]; } }
    return null;
  }
  function val(el) { return el ? $.trim(String($(el).val() || '').replace(/[ \t]+/g, ' ')) : ''; }
  function errBox(el) {
    var key = el.name.replace(/\W/g, '_');
    var box = el.parentNode.querySelector('.apf-err[data-for="' + key + '"]');
    if (!box) {
      box = document.createElement('div');
      box.className = 'apf-err';
      box.setAttribute('data-for', key);
      box.setAttribute('aria-live', 'polite');
      el.parentNode.appendChild(box);
    }
    return box;
  }
  function show(el, msg) {
    if (!el) { return; }
    errBox(el).textContent = msg || '';
    $(el).toggleClass('apf-invalid', !!msg).attr('aria-invalid', msg ? 'true' : 'false');
  }

  /* ---------------- dates ---------------- */
  function dateOf(prefix) {
    var d = liveField(prefix + '_date'), m = liveField(prefix + '_month'), y = liveField(prefix + '_year');
    if (!d || !m || !y) { return { el: null }; }
    var dv = parseInt(val(d), 10), mv = parseInt(val(m), 10), yv = parseInt(val(y), 10);
    var el = y;
    if (!dv || !mv || !yv) { return { el: el, empty: true }; }
    var dt = new Date(yv, mv - 1, dv);
    if (dt.getFullYear() !== yv || dt.getMonth() !== mv - 1 || dt.getDate() !== dv) { return { el: el, bad: true }; }
    return { el: el, date: dt };
  }
  function checkPassportDates() {
    var out = [], today = new Date(); today.setHours(0, 0, 0, 0);
    var iss = dateOf('passport_issue'), exp = dateOf('passport_expiry');
    var need = new Date(REF[0] + 2, REF[1] - 1, REF[2]);
    var mi = '', me = '';
    if (iss.el) {
      if (iss.empty || iss.bad) { mi = 'Please enter a valid passport date of issue.'; }
      else if (iss.date > today) { mi = 'Passport date of issue cannot be in the future.'; }
      show(iss.el, mi); if (mi) { out.push({ el: iss.el, msg: mi }); }
    }
    if (exp.el) {
      if (exp.empty || exp.bad) { me = 'Please enter a valid passport expiry date.'; }
      else if (exp.date < need) { me = 'Passport must be valid for at least 2 years as on ' + REF_TXT + ' (expiry on or after ' + need.getDate() + ' ' + need.toLocaleString('en-GB', { month: 'long' }) + ' ' + need.getFullYear() + ').'; }
      else if (iss.date && exp.date <= iss.date) { me = 'Passport expiry date must be after the date of issue.'; }
      show(exp.el, me); if (me) { out.push({ el: exp.el, msg: me }); }
    }
    return out;
  }

  /* ---------------- university preferences ---------------- */
  function checkPreferences() {
    var noms = [].slice.call(form.querySelectorAll('select[name="nomenclature[]"]')).filter(visible);
    var unis = [].slice.call(form.querySelectorAll('select[name="universty_choice[]"]')).filter(visible);
    var out = [], seen = {}, filled = 0, i;
    for (i = 0; i < noms.length; i++) {
      var n = val(noms[i]), u = unis[i] ? val(unis[i]) : '', msg = '';
      if (n === '' && u === '') { show(noms[i], ''); continue; }
      filled++;
      if (n === '' || u === '') { msg = 'Preference ' + (i + 1) + ' needs both a course and a university.'; }
      else if (seen[n + '|' + u]) { msg = 'Preference ' + (i + 1) + ' repeats an earlier preference.'; }
      seen[n + '|' + u] = 1;
      show(unis[i] || noms[i], msg);
      if (msg) { out.push({ el: unis[i] || noms[i], msg: msg }); }
    }
    if (noms.length && filled < 5) {
      var m5 = 'Please choose all 5 university preferences (' + filled + ' of 5 chosen).';
      var at = unis[Math.min(filled, unis.length - 1)] || noms[0];
      show(at, m5);
      out.push({ el: at, msg: m5 });
    }
    if (filled > 5) { out.push({ el: noms[5], msg: 'You can choose at most five university preferences.' }); }
    return out;
  }

  function checkOne(name) {
    if (!RULES[name]) { return null; }
    var el = liveField(name);
    if (!el || el.readOnly) { return null; }
    var msg = RULES[name](val(el));
    show(el, msg);
    return msg ? { el: el, msg: msg } : null;
  }
  function checkAll() {
    var errs = [];
    Object.keys(RULES).forEach(function (n) { var r = checkOne(n); if (r) { errs.push(r); } });
    errs = errs.concat(checkPassportDates(), checkPreferences());
    // Keep the order the fields appear on the page
    errs.sort(function (a, b) { return a.el.compareDocumentPosition(b.el) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1; });
    return errs;
  }

  /* ---------------- summary box ---------------- */
  var summary = document.createElement('div');
  summary.className = 'apf-summary';
  summary.setAttribute('role', 'alert');
  summary.setAttribute('tabindex', '-1');
  summary.style.display = 'none';
  form.insertBefore(summary, form.firstChild);
  function showSummary(title, items) {
    var html = '<strong>' + title + '</strong>';
    if (items && items.length) {
      html += '<ul>' + items.map(function (x, i) {
        return '<li><a href="#" data-i="' + i + '">' + $('<i>').text(x.msg).html() + '</a></li>';
      }).join('') + '</ul>';
    }
    summary.innerHTML = html;
    summary.style.display = 'block';
    summary._items = items || [];
    summary.scrollIntoView({ block: 'start' });
    summary.focus();
  }
  $(summary).on('click', 'a[data-i]', function (ev) {
    ev.preventDefault();
    var x = summary._items[+$(this).attr('data-i')];
    if (x && x.el) { x.el.scrollIntoView({ block: 'center' }); x.el.focus(); }
  });
  window.a2aAppformServerError = function (msg) {
    showSummary('Not saved. Please correct the following:', []);
    var p = document.createElement('div'); p.textContent = msg || 'Something went wrong.'; summary.appendChild(p);
    var n = document.createElement('div'); n.className = 'apf-note'; n.textContent = 'Your answers are kept on this page.';
    summary.appendChild(n);
  };

  /* ---------------- live checks ---------------- */
  $(form).on('blur change', 'input,select,textarea', function () {
    if (!this.name) { return; }
    if (RULES[this.name]) { checkOne(this.name); }
    else if (/^passport_(issue|expiry)_(date|month|year)$/.test(this.name)) { if (this.name.slice(-4) === 'year' || $(this).hasClass('apf-invalid') || $(form).find('.apf-invalid').length) { checkPassportDates(); } }
    else if (/^(nomenclature|universty_choice)\[\]$/.test(this.name) && $(this).hasClass('apf-invalid')) { checkPreferences(); }
  });
  $(form).on('input', 'input,textarea', function () {
    if (this.name && $(this).hasClass('apf-invalid') && RULES[this.name]) { checkOne(this.name); }
  });

  // Runs before custom.js's own submit handler (capture phase on the document)
  document.addEventListener('submit', function (ev) {
    if (ev.target !== form) { return; }
    var errs = checkAll();
    if (errs.length) {
      ev.preventDefault();
      ev.stopImmediatePropagation();
      showSummary('Please correct ' + errs.length + (errs.length === 1 ? ' item' : ' items') + ' before you continue:', errs);
      return;
    }
    summary.style.display = 'none';
    saveDraft();
  }, true);

  /* ---------------- essay must be typed, not pasted ---------------- */
  var essay = form.querySelector('[name="english_test_essay"]');
  if (essay) {
    // Live word counter. Replaces the old one in custom.js, which counted on
    // key-down (always one key behind), re-scanned the whole text and drew a
    // new icon on every key. This one counts after each change (batched, at most
    // about 30 times a second) with the same word rule as the server.
    $(essay).off('keydown');
    $(form).find('#charlimit').closest('.col-sm-6').hide();
    var counter = document.createElement('div');
    counter.className = 'apf-wordcount';
    counter.setAttribute('aria-live', 'polite');
    essay.parentNode.appendChild(counter);
    var pending = false;
    var paint = function () {
      pending = false;
      var n = words(essay.value);
      var state = n === 0 ? '' : (n < 50 ? 'low' : (n > 500 ? 'high' : 'ok'));
      counter.className = 'apf-wordcount' + (state ? ' is-' + state : '');
      counter.textContent = n + ' / 500 words' +
        (n < 50 ? '  •  ' + (50 - n) + ' more needed (minimum 50)' :
         n > 500 ? '  •  ' + (n - 500) + ' over the limit' :
         '  •  ' + (500 - n) + ' left');
    };
    $(essay).on('input', function () {
      if (!pending) { pending = true; setTimeout(paint, 30); }
    });
    paint();

    var essayNote = function () {
      var n = errBox(essay);
      n.textContent = 'Copy and paste is not allowed in the essay. Please type it yourself.';
      setTimeout(function () { if (n.textContent.indexOf('Copy and paste') === 0) { n.textContent = ''; } }, 4000);
    };
    $(essay).on('paste drop cut copy', function (ev) { ev.preventDefault(); essayNote(); })
      .on('dragover', function (ev) { ev.preventDefault(); })
      .on('contextmenu', function (ev) { ev.preventDefault(); })
      .on('keydown', function (ev) {
        // Ctrl/Cmd+V, Shift+Insert (paste); Ctrl/Cmd+C/X (copy / cut)
        var k = (ev.key || '').toLowerCase();
        if (((ev.ctrlKey || ev.metaKey) && (k === 'v' || k === 'c' || k === 'x')) || (ev.shiftKey && k === 'insert')) {
          ev.preventDefault(); essayNote();
        }
      })
      .attr('spellcheck', 'true');
    // Text inserted without a key press (drag-and-drop, browser "paste as") is refused too
    essay.addEventListener('beforeinput', function (ev) {
      if (ev.inputType && /^insertFrom(Paste|Drop|Yank)/.test(ev.inputType)) { ev.preventDefault(); essayNote(); }
    });
  }

  /* ---------------- auto-save in this browser ---------------- */
  var ready = false;
  function store() { try { return window.localStorage; } catch (e) { return null; } }
  function collect() {
    var data = {};
    [].slice.call(form.elements).forEach(function (el) {
      if (!el.name || NEVER.test(el.name) || el.type === 'file' || el.type === 'submit' || el.type === 'button' || el.readOnly) { return; }
      if (el.type === 'hidden') { return; }
      if (el.name.slice(-2) === '[]') { return; } // preferences reload their lists from the server
      if ((el.type === 'radio' || el.type === 'checkbox') && !el.checked) { return; }
      if (!visible(el) && fieldsNamed(el.name).length > 1) { return; }
      data[el.name] = $(el).val();
    });
    return data;
  }
  function saveDraft() {
    if (!ready) { return; }
    var s = store(); if (!s) { return; }
    try { s.setItem(KEY, JSON.stringify({ at: new Date().toISOString(), data: collect() })); } catch (e) {}
    var t = new Date(), pad = function (n) { return (n < 10 ? '0' : '') + n; };
    $('#apfSaved').text('Saved in this browser at ' + pad(t.getHours()) + ':' + pad(t.getMinutes()) + ':' + pad(t.getSeconds()) + '. Press Next to save to your application.');
  }
  function clearDraft() { var s = store(); try { if (s) { s.removeItem(KEY); } } catch (e) {} }
  window.a2aAppformSaved = function () { clearDraft(); $('#apfSaved').text('Saved to your application.'); };

  $(form).on('input change', 'input,select,textarea', function () {
    if (this.type === 'file' || NEVER.test(this.name || '')) { return; }
    saveDraft();
  });
  $(window).on('pagehide beforeunload', saveDraft);

  // Restore answers typed since the last successful save
  (function restore() {
    var s = store(), raw = null, d = null;
    try { raw = s ? s.getItem(KEY) : null; d = raw ? JSON.parse(raw) : null; } catch (e) { d = null; }
    if (d && d.data) {
      var changed = 0;
      Object.keys(d.data).forEach(function (n) {
        var el = liveField(n) || fieldsNamed(n)[0];
        if (!el || el.readOnly || NEVER.test(n)) { return; }
        if (el.type === 'radio' || el.type === 'checkbox') {
          fieldsNamed(n).forEach(function (r) { r.checked = (r.value === d.data[n]); });
          return;
        }
        if (String($(el).val()) === String(d.data[n])) { return; }
        if (el.tagName === 'SELECT' && !$(el).find('option[value="' + String(d.data[n]).replace(/"/g, '\\"') + '"]').length) { return; }
        $(el).val(d.data[n]);
        fire(el, 'change');
        changed++;
      });
      if (changed) {
        var b = document.createElement('div');
        b.className = 'apf-restored';
        b.textContent = 'Answers you typed on ' + new Date(d.at).toLocaleString() + ' but had not yet saved have been filled in again. Check them and press Next to save.';
        form.insertBefore(b, summary.nextSibling);
      }
    }
    ready = true;
  })();

  // University preferences (item 22) only appear after "Course Main Stream" fires a
  // change. When that list has a single option (e.g. only "Ayurveda, Yoga, Unani,
  // Siddha and Homeopathy"), it is already selected and can never "change", so the
  // preference rows stayed hidden. Show them whenever a stream is selected.
  (function () {
    // Look the elements up every time: choosing a Level of Course can redraw the
    // stream list, which replaces the <select> itself.
    var ensure = function () {
      var ct = form.querySelector('#course_type'), box = form.querySelector('#courseContainer');
      // only when the box itself is switched off - never re-load saved preferences
      if (ct && box && ct.value && box.style.display === 'none') { fire(ct, 'change'); }
      // All five preferences are required: show five rows once the list is on screen
      if (box && box.style.display !== 'none') {
        var rows = box.querySelectorAll('.courseRow'), guard = 0;
        while (rows.length && rows.length < 5 && guard++ < 5) {
          var add = rows[rows.length - 1].querySelector('.addRow');
          if (!add) { break; }
          add.click();
          rows = box.querySelectorAll('.courseRow');
        }
        [].forEach.call(box.querySelectorAll('.removeRow'), function (b) { b.style.display = 'none'; });
      }
    };
    // custom.js binds its handler in a jQuery ready callback (run a moment later),
    // the page can load custom.js more than once, and the stream list is refilled
    // by AJAX - so check twice a second while this form is on screen.
    var timer = setInterval(function () {
      if (!document.body.contains(form)) { clearInterval(timer); return; }
      ensure();
    }, 500);
    form.a2aEnsureCourses = ensure; // for support checks in the browser console
  })();

  // Status line under the buttons
  var bar = document.createElement('div');
  bar.id = 'apfSaved';
  bar.className = 'apf-saved';
  bar.textContent = 'Your answers are saved in this browser as you type, so a refresh does not lose them. Press Next to save them to your application.';
  var nextBtn = document.getElementById('step-one-application');
  (nextBtn ? nextBtn.closest('.name-sec') || nextBtn.parentNode : form).parentNode.appendChild(bar);
})(jQuery);
