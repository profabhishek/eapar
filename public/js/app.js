/* ICCR e-APAR – small page behaviours. No inline scripts are used anywhere (strict CSP). */
(function () {
    'use strict';

    // Confirmation before important submits: <button data-confirm="Are you sure?">
    document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-confirm]');
        if (el && !window.confirm(el.getAttribute('data-confirm'))) {
            e.preventDefault();
            e.stopPropagation();
        }
    }, true);

    // Prevent double submission: disable submit buttons once a form is sent.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.dataset.submitted === '1') {
            e.preventDefault();
            return;
        }
        form.dataset.submitted = '1';
        // Keep the clicked button's name/value (e.g. action=submit) by copying it into a hidden input.
        var btn = e.submitter;
        if (btn && btn.name) {
            var h = document.createElement('input');
            h.type = 'hidden';
            h.name = btn.name;
            h.value = btn.value;
            form.appendChild(h);
        }
        setTimeout(function () {
            form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = true; });
        }, 0);
    });

    // Show/hide a block depending on a select or radio value:
    // <select data-toggle-target="#box" data-toggle-value="doubtful">
    function applyToggle(el) {
        var target = document.querySelector(el.getAttribute('data-toggle-target'));
        if (!target) { return; }
        var want = el.getAttribute('data-toggle-value');
        var value;
        if (el.type === 'radio') {
            var checked = document.querySelector('input[name="' + el.name + '"]:checked');
            value = checked ? checked.value : null;
        } else {
            value = el.value;
        }
        target.classList.toggle('d-none', value !== want);
    }
    // CAPTCHA: load a fresh image on request
    document.querySelectorAll('[data-captcha-refresh]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var img = document.querySelector('[data-captcha-image]');
            var input = document.getElementById('captcha');
            if (img) { img.src = img.getAttribute('data-captcha-image') + '?t=' + Date.now(); }
            if (input) { input.value = ''; input.focus(); }
        });
    });

    document.querySelectorAll('[data-toggle-target]').forEach(function (el) {
        applyToggle(el);
        el.addEventListener('change', function () { applyToggle(el); });
    });
})();
