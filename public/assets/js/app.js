// SPDX-License-Identifier: MIT — c00d Directory
// Progressive enhancement only; every page works with JS disabled.
(function () {
    'use strict';

    // Stamp the submit form's fill-time field. Bots that post the raw form
    // without executing JS send _ts=0, which the server accepts (no-JS users),
    // while scripted replays that reuse a stale timestamp are rejected.
    var ts = document.getElementById('c00d-ts');
    if (ts) {
        ts.value = Math.floor(Date.now() / 1000);
    }

    // Theme toggle. The initial theme is already set by the inline script in
    // <head>; this only flips it and remembers the visitor's choice.
    var toggle = document.getElementById('c00d-theme-toggle');
    if (toggle) {
        toggle.addEventListener('click', function () {
            var next = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', next);
            try { localStorage.setItem('c00d-theme', next); } catch (e) {}
        });
    }

    // Menu: <details> already opens and closes on its own; this only adds the
    // conveniences it lacks — Escape and clicking away.
    var panels = [].slice.call(document.querySelectorAll('#c00d-menu, .sortmenu'));
    if (panels.length) {
        document.addEventListener('click', function (e) {
            panels.forEach(function (d) {
                if (d.open && !d.contains(e.target)) { d.open = false; }
            });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') { return; }
            panels.forEach(function (d) {
                if (!d.open) { return; }
                d.open = false;
                var s = d.querySelector('summary');
                if (s) { s.focus(); }
            });
        });
    }

    // Keep the hover description inside the viewport on narrow screens.
    document.addEventListener('mouseover', function (e) {
        var item = e.target.closest && e.target.closest('.site-item');
        if (!item) return;
        var floater = item.querySelector('.site-description.floater');
        if (floater) floater.style.maxWidth = Math.min(320, window.innerWidth - 20) + 'px';
    });
})();

/* ---------------------------------------------------------------------------
 * Category icon generation.
 *
 * Progressive: the button only exists when a generator is configured, and the
 * textarea works by hand regardless. Nothing here is required to save a
 * category.
 * ------------------------------------------------------------------------ */
(function () {
    'use strict';

    var button = document.getElementById('c00d-icon-generate');
    if (!button) { return; }

    var field   = document.getElementById('c00d-icon-field');
    var subject = document.getElementById('c00d-icon-subject');
    var status  = document.getElementById('c00d-icon-status');
    var preview = document.getElementById('c00d-icon-preview');

    function say(message, isError) {
        status.textContent = message || '';
        status.classList.toggle('is-error', !!isError);
    }

    button.addEventListener('click', function () {
        var described = (subject.value || '').trim();
        if (!described) {
            say('Describe the category first.', true);
            subject.focus();
            return;
        }

        button.disabled = true;
        say('Drawing…');

        var body = new FormData();
        body.append('subject', described);
        body.append('csrf_token', button.dataset.token);

        fetch(button.dataset.endpoint, {
            method: 'POST',
            body: body,
            credentials: 'same-origin'
        })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
            .then(function (res) {
                if (!res.ok || !res.data.svg) {
                    say(res.data.error || 'That did not work. Try again.', true);
                    return;
                }

                field.value = res.data.svg;

                // The server already sanitised this; assigning to innerHTML is
                // rendering what it just approved, not trusting the response.
                preview.querySelector('.category-icon').innerHTML = res.data.svg;
                preview.hidden = false;
                say('Drawn. Save the category to keep it.');
            })
            .catch(function () {
                say('Could not reach the server.', true);
            })
            .then(function () {
                button.disabled = false;
            });
    });
}());
