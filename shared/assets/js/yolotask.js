/* ============================================================
   YOLOTASK V2 — UI runtime (vanilla JS, no dependencies)
   Requires: shared/assets/css/yolotask.css class names
   ============================================================ */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  /* ---------- Header scroll state ---------- */
  function initHeaderScroll() {
    var header = document.querySelector('.site-header');
    if (!header) return;
    var update = function () {
      header.classList.toggle('is-scrolled', window.scrollY > 8);
    };
    update();
    window.addEventListener('scroll', update, { passive: true });
  }

  /* ---------- Toasts ---------- */
  var ICONS = {
    success: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>',
    error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/></svg>',
    warning: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/></svg>',
    info: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>'
  };

  function getToastContainer() {
    var container = document.querySelector('.toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    return container;
  }

  function dismissToast(toast) {
    if (toast.dataset.dismissing) return;
    toast.dataset.dismissing = '1';
    var remove = function () {
      if (toast.parentNode) toast.parentNode.removeChild(toast);
    };
    if (reduceMotion.matches) { remove(); return; }
    toast.classList.add('is-hiding');
    toast.addEventListener('animationend', remove, { once: true });
    setTimeout(remove, 400); /* safety net */
  }

  function showToast(message, type) {
    type = ICONS[type] ? type : 'info';
    var toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
    toast.innerHTML =
      '<span class="toast-icon" aria-hidden="true">' + ICONS[type] + '</span>' +
      '<div class="toast-body"><div class="toast-msg"></div></div>' +
      '<button type="button" class="toast-close" aria-label="Dismiss notification">' +
      '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>' +
      '</button>';
    toast.querySelector('.toast-msg').textContent = String(message);
    toast.querySelector('.toast-close').addEventListener('click', function () { dismissToast(toast); });
    getToastContainer().appendChild(toast);
    setTimeout(function () { dismissToast(toast); }, type === 'error' ? 7000 : 4500);
    return toast;
  }

  function initServerToasts() {
    document.querySelectorAll('.toast[data-auto]').forEach(function (toast) {
      var ttl = parseInt(toast.getAttribute('data-auto'), 10);
      if (isNaN(ttl) || ttl < 500) ttl = 4500;
      setTimeout(function () { dismissToast(toast); }, ttl);
    });
    document.addEventListener('click', function (event) {
      var closer = event.target.closest('[data-toast-dismiss]');
      if (closer) {
        var toast = closer.closest('.toast');
        if (toast) dismissToast(toast);
      }
    });
  }

  /* ---------- Page transitions ---------- */
  function initPageTransitions() {
    document.documentElement.classList.add('js-anim');
    /* Animate the content, never <body>: a transform on body unpins the fixed header and dock. */
    var main = document.querySelector('main') || document.body;
    if (main !== document.body) main.classList.add('page-enter');
    window.addEventListener('pageshow', function () { main.style.opacity = ''; main.style.transform = ''; });

    if (reduceMotion.matches) return;

    document.addEventListener('click', function (event) {
      if (event.defaultPrevented) return;
      if (event.button !== 0) return;
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

      var link = event.target.closest('a[href]');
      if (!link) return;
      if (link.target && link.target !== '_self') return;
      if (link.hasAttribute('download')) return;
      if (link.protocol !== 'http:' && link.protocol !== 'https:') return;

      var url;
      try { url = new URL(link.href, window.location.href); } catch (e) { return; }
      if (url.origin !== window.location.origin) return;
      if (url.pathname === window.location.pathname && url.hash) return; /* in-page anchor */
      if (link.getAttribute('href').charAt(0) === '#') return;

      event.preventDefault();
      main.style.transition = 'opacity 180ms ease, transform 180ms ease';
      main.style.opacity = '0';
      main.style.transform = 'translateY(6px)';
      setTimeout(function () { window.location.href = link.href; }, 190);
    });
  }

  /* ---------- Confirm buttons and resend countdowns ---------- */
  function initConfirmAndCountdown() {
    document.addEventListener('click', function (event) {
      var btn = event.target.closest('[data-confirm]');
      if (btn && !window.confirm(btn.getAttribute('data-confirm'))) event.preventDefault();
    });
    document.querySelectorAll('[data-countdown]').forEach(function (btn) {
      var left = parseInt(btn.getAttribute('data-countdown'), 10) || 0;
      var label = 'send a new code';
      var tick = function () {
        if (left <= 0) { btn.disabled = false; btn.textContent = label; return; }
        btn.textContent = label + ' in ' + left + 's';
        left -= 1;
        setTimeout(tick, 1000);
      };
      tick();
    });
  }

  /* ---------- Copy buttons and dismissible announcements (Phase 6) ---------- */
  function initCopyAndAnnouncements() {
    document.addEventListener('click', function (event) {
      var btn = event.target.closest('[data-copy]');
      if (!btn) return;
      var field = document.querySelector(btn.getAttribute('data-copy'));
      if (!field) return;
      var text = field.value || field.textContent || '';
      var done = function () { var old = btn.textContent; btn.textContent = 'Copied'; setTimeout(function () { btn.textContent = old; }, 1600); };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done, function () { field.select(); document.execCommand('copy'); done(); });
      } else {
        field.select(); try { document.execCommand('copy'); } catch (e) { /* ignore */ } done();
      }
    });
    document.querySelectorAll('[data-announcement]').forEach(function (banner) {
      var key = 'yt_ann_' + banner.getAttribute('data-announcement');
      try { if (localStorage.getItem(key) === '1') { banner.hidden = true; return; } } catch (e) { /* storage off */ }
      var close = banner.querySelector('[data-announcement-dismiss]');
      if (close) close.addEventListener('click', function () {
        banner.hidden = true;
        try { localStorage.setItem(key, '1'); } catch (e) { /* storage off */ }
      });
    });
  }

  /* ---------- Chip pickers ([data-chip-select]): live counter, lock at the maximum ---------- */
  function initChipSelect() {
    document.querySelectorAll('[data-chip-select]').forEach(function (set) {
      var max = parseInt(set.getAttribute('data-chip-max'), 10) || 3;
      var boxes = set.querySelectorAll('input[type=checkbox]');
      var count = set.querySelector('[data-chip-count]');
      var sync = function () {
        var n = 0;
        boxes.forEach(function (b) { if (b.checked) n += 1; });
        boxes.forEach(function (b) { b.disabled = !b.checked && n >= max; b.closest('.chip').classList.toggle('is-locked', b.disabled); });
        if (count) count.textContent = n + ' / ' + max;
      };
      set.addEventListener('change', sync);
      sync();
    });
  }

  /* ---------- Show / hide password (presentation only; the input keeps its name and type on submit) ---------- */
  var EYE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  var EYE_OFF = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.9 4.2A10.4 10.4 0 0 1 12 4c6.5 0 10 8 10 8a18 18 0 0 1-2.2 3.2M6.6 6.6A17.6 17.6 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6M3 3l18 18M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';
  function initPasswordToggles() {
    document.querySelectorAll('.field input[type="password"]').forEach(function (input) {
      if (input.hidden || input.closest('.pw-wrap')) return;
      var wrap = document.createElement('div');
      wrap.className = 'pw-wrap';
      input.parentNode.insertBefore(wrap, input);
      wrap.appendChild(input);
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'pw-toggle';
      btn.setAttribute('aria-label', 'Show password');
      btn.setAttribute('aria-pressed', 'false');
      btn.innerHTML = EYE;
      btn.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        btn.innerHTML = show ? EYE_OFF : EYE;
      });
      if (input.form) input.form.addEventListener('submit', function () { input.type = 'password'; });
      wrap.appendChild(btn);
    });
  }

  /* ---------- Password strength guidance (register / reset; guidance only, the server rules decide) ----------
     <div data-pw-meter="password" data-pw-confirm="password_confirmation" data-pw-min="12" hidden> next to the fields.
     Nothing is sent anywhere; the meter only reads the field as it is typed. */
  function initPasswordStrength() {
    document.querySelectorAll('[data-pw-meter]').forEach(function (meter) {
      var input = document.getElementById(meter.getAttribute('data-pw-meter'));
      if (!input) return;
      var confirm = document.getElementById(meter.getAttribute('data-pw-confirm') || '');
      var min = parseInt(meter.getAttribute('data-pw-min'), 10) || 12;
      var bar = meter.querySelector('[data-pw-bar]'), label = meter.querySelector('[data-pw-label]');
      var rules = meter.querySelectorAll('[data-pw-rule]');
      var match = document.querySelector('[data-pw-match]');
      var names = ['Too short', 'Weak', 'Fair', 'Good', 'Strong'];
      meter.hidden = false;
      function score(v) {
        var checks = { length: v.length >= min, mix: /[a-z]/.test(v) && /[A-Z]/.test(v), number: /\d/.test(v), symbol: /[^A-Za-z0-9]/.test(v) };
        rules.forEach(function (li) { var ok = !!checks[li.getAttribute('data-pw-rule')]; li.classList.toggle('is-met', ok); li.setAttribute('aria-label', li.textContent.trim() + (ok ? ' (done)' : '')); });
        if (!checks.length) return 0;
        var n = 1 + (checks.mix ? 1 : 0) + (checks.number ? 1 : 0) + (checks.symbol ? 1 : 0);
        if (v.length >= min + 4 && n < 4) n += 1;
        return Math.min(4, n);
      }
      function update() {
        var v = input.value, s = v === '' ? -1 : score(v);
        meter.setAttribute('data-score', String(s));
        bar.style.width = s < 0 ? '0%' : (s === 0 ? '12%' : (s * 25) + '%');
        label.textContent = s < 0 ? 'Strength shows as you type.' : names[s] + (s === 0 ? ' — at least ' + min + ' characters' : '');
        if (match && confirm) {
          var c = confirm.value;
          match.hidden = c === '';
          var same = c !== '' && c === v;
          match.textContent = same ? 'Passwords match.' : 'Passwords do not match yet.';
          match.className = 'pw-match ' + (same ? 'is-ok' : 'is-off');
        }
      }
      input.addEventListener('input', update);
      if (confirm) confirm.addEventListener('input', update);
      update();
    });
  }

  /* ---------- Active bottom nav ---------- */
  function initActiveNav() {
    if (document.querySelector('.bottom-nav a.active')) return; /* server already marked it */
    var path = window.location.pathname.replace(/\/+$/, '') || '/';
    document.querySelectorAll('.bottom-nav a[href]').forEach(function (link) {
      var href = link.getAttribute('href');
      if (!href || href.charAt(0) === '#') return;
      var url;
      try { url = new URL(link.href, window.location.href); } catch (e) { return; }
      if (url.origin !== window.location.origin) return;
      var linkPath = url.pathname.replace(/\/+$/, '') || '/';
      if (linkPath === path || (linkPath !== '/' && path.indexOf(linkPath + '/') === 0)) {
        link.classList.add('active');
        link.setAttribute('aria-current', 'page');
      }
    });
  }


  /* ---------- Live forms: submit in the background and swap the page content (no reload) ----------
     Mark a <form method="post"> with data-live. The server keeps its normal POST -> 303 -> GET flow;
     we fetch it, show the flash as a toast and swap <main>. Rows marked data-live-row slide out at once
     when the pressed button carries data-live-leave. Without fetch the form submits normally. */
  function initLiveForms() {
    if (!window.fetch || !window.DOMParser || !window.URLSearchParams) return;
    var main = document.getElementById('main');
    if (!main) return;
    var busy = false;

    document.addEventListener('submit', function (event) {
      var form = event.target;
      if (event.defaultPrevented || !form.matches || !form.matches('form[data-live]')) return;
      if (busy) { event.preventDefault(); return; }
      var submitter = event.submitter || form.querySelector('[type=submit][data-live-last]') || null;
      event.preventDefault();
      busy = true;

      var body = new URLSearchParams();
      new FormData(form).forEach(function (v, k) { if (typeof v === 'string') body.append(k, v); });
      if (submitter && submitter.name) body.append(submitter.name, submitter.value);

      var row = form.closest('[data-live-row]');
      var leaving = !!(row && submitter && submitter.hasAttribute('data-live-leave'));
      var buttons = form.querySelectorAll('button, input[type=submit]');
      var label = submitter ? submitter.textContent : '';
      buttons.forEach(function (b) { b.disabled = true; });
      if (submitter && submitter.getAttribute('data-live-busy')) submitter.textContent = submitter.getAttribute('data-live-busy');
      if (row) row.classList.add(leaving ? 'is-leaving' : 'is-busy');

      var restore = function () {
        buttons.forEach(function (b) { b.disabled = false; });
        if (submitter && submitter.getAttribute('data-live-busy')) submitter.textContent = label;
        if (row) row.classList.remove('is-leaving', 'is-busy');
        busy = false;
      };

      // form.action is shadowed when a button or input inside the form is named "action" (it returns
      // that element, which became the path "[object HTMLButtonElement]" and a 404), so read the attribute.
      var target = form.getAttribute('action');
      target = target ? new URL(target, window.location.href).href : window.location.href;
      fetch(target, {
        method: 'POST',
        body: body,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'fetch' },
        redirect: 'follow'
      }).then(function (res) {
        return res.text().then(function (html) { return { res: res, html: html }; });
      }).then(function (r) {
        var doc = new DOMParser().parseFromString(r.html, 'text/html');
        var next = doc.getElementById('main');
        if (!r.res.ok || !next) { window.location.href = r.res.url || window.location.href; return; }
        doc.querySelectorAll('.toast-container .toast').forEach(function (t) {
          var msg = t.querySelector('.toast-msg');
          var type = (t.className.match(/toast-(success|error|warning|info)/) || [])[1] || 'info';
          if (msg) showToast(msg.textContent.trim(), type);
        });
        var swap = function () {
          var keep = row ? row.getAttribute('data-live-row') : null;
          main.innerHTML = next.innerHTML;
          if (doc.title) document.title = doc.title;
          var url = r.res.url ? new URL(r.res.url) : null;
          if (url && url.origin === window.location.origin && (url.pathname + url.search) !== (window.location.pathname + window.location.search)) {
            history.pushState({ live: 1 }, '', url.pathname + url.search);
          }
          if (keep) {
            var same = main.querySelector('[data-live-row="' + keep + '"]');
            if (same) same.classList.add('is-fresh');
          }
          busy = false;
        };
        if (leaving && !reduceMotion.matches) setTimeout(swap, 120); else swap();
      }).catch(function () {
        restore();
        showToast('Network problem. Nothing changed, please try again.', 'error');
      });
    });

    window.addEventListener('popstate', function (e) { if (e.state && e.state.live) window.location.reload(); });
  }

  /* ---------- Boot ---------- */
  function boot() {
    initPasswordToggles();
    initPasswordStrength();
    initHeaderScroll();
    initServerToasts();
    initPageTransitions();
    initActiveNav();
    initConfirmAndCountdown();
    initCopyAndAnnouncements();
    initChipSelect();
    initLiveForms();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }

  window.YT = {
    toast: showToast,
    dismissToast: dismissToast
  };
})();
