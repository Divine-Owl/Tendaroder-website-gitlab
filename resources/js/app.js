// Theme controller.
//
// The public register owns a no-JS form (`[data-theme-toggle]`) whose POST
// sets the server cookie; the server renders `.dark` from it. This script
// only (a) mirrors that preference into localStorage on submit so the same
// key reaches the internal register, and (b) injects a fallback toggle on
// pages that do not carry the form (the internal register's standalone
// documents), applying the class and persisting it.
(() => {
    // Skip link: transfer focus to the main landmark. Native hash navigation
    // only changes the URL — it does not move focus — so handle it here.
    // Dependency-free, guarded for missing elements, and registered before
    // the theme-toggle branch (which may early-return).
    const skipLink = document.querySelector('a[href="#konten"]');
    if (skipLink) {
        skipLink.addEventListener('click', (event) => {
            event.preventDefault();
            const main = document.getElementById('konten');
            if (!main) return;
            main.setAttribute('tabindex', '-1');
            main.focus({ preventScroll: false });
            window.location.hash = 'konten';
        });
    }

    // Error summary: a server-rendered `role="alert"` is never announced on
    // its own, so the reliable path is focus. The summary renders only after
    // a failed submit, so its presence is the signal — focus it when it is
    // there. Registered before the theme-toggle branch, which may return.
    document.addEventListener('DOMContentLoaded', () => {
        if (document.querySelector('[data-error-summary]')) {
            const summary = document.querySelector('[data-error-summary]');
            if (!summary.hasAttribute('tabindex')) {
                summary.setAttribute('tabindex', '-1');
            }
            summary.focus({ preventScroll: false });
        }
    });

    // Dropdown disclosure state (`components/dropdown.blade.php`).
    //
    // A pointer travelling from one trigger to an item in that trigger's panel
    // passes over a neighbouring trigger, because the panels sit directly under
    // a row of adjacent buttons. Revealing on plain `:hover` handed the menu to
    // the neighbour mid-journey, which made the menu impossible to use.
    //
    // So the panel follows an intent delay: it opens only after the pointer has
    // settled here, and it stays open for a grace period after the pointer
    // leaves, long enough to cross the gap and re-enter through the panel
    // itself. A browser without JS keeps the plain CSS hover fallback, gated on
    // `html:not(.has-js)`.
    if (document.querySelector('[data-dropdown]')) {
        document.documentElement.classList.add('has-js');

        const OPEN_AFTER = 140;
        const CLOSE_AFTER = 260;

        const sync = () => {
            document.querySelectorAll('[data-dropdown]').forEach((wrap) => {
                const trigger = wrap.querySelector('[aria-controls]');
                if (!trigger) return;
                trigger.setAttribute(
                    'aria-expanded',
                    wrap.hasAttribute('data-open') ? 'true' : 'false'
                );
            });
        };

        document.querySelectorAll('[data-dropdown]').forEach((wrap) => {
            let openTimer = null;
            let closeTimer = null;

            const show = () => {
                wrap.setAttribute('data-open', 'true');
                sync();
            };

            wrap.addEventListener('pointerenter', () => {
                window.clearTimeout(closeTimer);
                window.clearTimeout(openTimer);
                openTimer = window.setTimeout(show, OPEN_AFTER);
            });

            wrap.addEventListener('pointerleave', () => {
                window.clearTimeout(openTimer);
                window.clearTimeout(closeTimer);
                closeTimer = window.setTimeout(() => {
                    wrap.removeAttribute('data-open');
                    sync();
                }, CLOSE_AFTER);
            });

            // Keyboard and touch open immediately and stay open while focus is
            // inside, with no intent delay to wait through.
            wrap.addEventListener('focusin', () => {
                window.clearTimeout(openTimer);
                window.clearTimeout(closeTimer);
                show();
            });

            wrap.addEventListener('focusout', (event) => {
                if (!wrap.contains(event.relatedTarget)) {
                    wrap.removeAttribute('data-open');
                    sync();
                }
            });
        });
    }

    const KEY = 'tendaroder-theme';
    const darkNow = () => document.documentElement.classList.contains('dark');
    const apply = (theme) => {
        document.documentElement.classList.toggle('dark', theme === 'dark');
    };
    const persist = (theme) => {
        try {
            localStorage.setItem(KEY, theme);
        } catch (e) {
            /* storage unavailable — class still applies for this page */
        }
    };

    // Show-password toggles: a `[data-show-password]` button flips its
    // sibling password input between password/text.
    document.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-show-password]');
        if (!btn) return;
        const input = document.getElementById(btn.getAttribute('data-show-password'));
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show
            ? (btn.dataset.hide || 'Sembunyikan')
            : (btn.dataset.show || 'Tampilkan');
        input.focus();
    });

    // Tent calculator (`/kalkulator`): re-submit the GET form as the visitor
    // edits, so the server renders the new estimate. Debounced, and only when
    // the form is valid — a submit the browser would refuse is not sent.
    // Without JS the form still submits: there is one implementation of the
    // maths, and it is the server's.
    const calcForm = document.querySelector('[data-calculator-form]');
    const calcResult = document.querySelector('[data-calculator-result]');
    if (calcForm && calcResult && typeof calcForm.requestSubmit === 'function') {
        let calcTimer = null;
        const calcSchedule = () => {
            if (calcTimer !== null) clearTimeout(calcTimer);
            calcTimer = setTimeout(() => {
                if (calcForm.checkValidity()) calcForm.requestSubmit();
            }, 250);
        };
        calcForm.addEventListener('input', calcSchedule);
        calcForm.addEventListener('change', calcSchedule);
    }

    // Fragment navigation: swap a section in place instead of reloading the
    // page (public lists/filters, tabs, internal report filters). A
    // `[data-fragment-link]` anchor or `[data-fragment-form]` form targets a
    // container via `data-fragment-target="#sel"`; the server returns JSON
    // `{ html }` for the fragment. Falls back to a normal navigation when
    // the fetch fails or the API is missing — so no-JS still works.
    const fragmentSwap = async (url, targetSel) => {
        const target = document.querySelector(targetSel);
        if (!target) return false;
        const res = await fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) return false;
        const data = await res.json().catch(() => null);
        if (!data || typeof data.html !== 'string') return false;
        target.innerHTML = data.html;
        // Fade the swapped region in so the change reads as a change rather
        // than a pop. Restarting the animation needs a forced reflow — the
        // class is removed, the layout computed, then re-added.
        target.classList.remove('fragment-in');
        void target.offsetWidth;
        target.classList.add('fragment-in');
        // The swap destroys the link or form that asked for it, so focus
        // would fall to <body>. Announce the new region politely and move
        // focus into it, so the change is both read and reachable.
        if (!target.hasAttribute('aria-live')) {
            target.setAttribute('aria-live', 'polite');
        }
        if (!target.hasAttribute('tabindex')) {
            target.setAttribute('tabindex', '-1');
        }
        target.focus({ preventScroll: false });
        return true;
    };

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-fragment-link]');
        if (!link) return;
        const target = link.getAttribute('data-fragment-target');
        if (!target) return;
        event.preventDefault();
        fragmentSwap(link.href, target).then((ok) => {
            if (ok) history.replaceState(null, '', link.href);
            else window.location.href = link.href;
        });
    });

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-fragment-form]');
        if (!form) return;
        const target = form.getAttribute('data-fragment-target');
        if (!target) return;
        event.preventDefault();
        const url = form.action + '?' + new URLSearchParams(new FormData(form)).toString();
        fragmentSwap(url, target).then((ok) => {
            if (ok) history.replaceState(null, '', url);
            else form.submit();
        });
    });

    // Flip the theme inside a View Transition so the change sweeps diagonally
    // (CSS keyframes in app.css). Falls back to a plain flip when the API
    // is unavailable; reduced-motion is handled purely in CSS.
    const applyThemeWithSweep = (theme) => {
        const flip = () => apply(theme);
        if (typeof document.startViewTransition === 'function') {
            document.startViewTransition(flip);
        } else {
            flip();
        }
    };

    // Apply a stored preference (system scheme only when nothing is stored).
    let stored = null;
    try {
        stored = localStorage.getItem(KEY);
    } catch (e) {
        /* ignore */
    }
    if (stored !== null) {
        apply(stored);
    } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        apply('dark');
    }

    // The public toggle is a plain link: sweep the theme in place and sync
    // the server cookie without navigating (the href stays as a no-JS
    // fallback, refreshed after each flip so it always points at the
    // opposite state). The icon and its bilingual label mirror the new
    // state too, so the control never describes the theme it just left.
    const SUN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" class="h-4 w-4"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>';
    const MOON = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="h-4 w-4"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
    const toggle = document.querySelector('[data-theme-toggle]');
    if (toggle) {
        toggle.addEventListener('click', (event) => {
            event.preventDefault();
            const next = darkNow() ? 'light' : 'dark';
            persist(next);
            applyThemeWithSweep(next);
            toggle.innerHTML = next === 'dark' ? MOON : SUN;
            const label = next === 'dark' ? 'Gelap / Dark' : 'Terang / Light';
            toggle.setAttribute('title', label);
            toggle.setAttribute('aria-label', label);
            toggle.setAttribute('aria-pressed', next === 'dark' ? 'true' : 'false');
            toggle.setAttribute('href', '/set-theme?theme=' + (next === 'dark' ? 'light' : 'dark'));
            fetch('/set-theme?theme=' + next).catch(() => {});
        });
        return;
    }

    // Internal register: inject a toggle (fixed, top-right, hairline-styled).
    const label = () => (darkNow() ? 'Terang / Light' : 'Gelap / Dark');
    const button = document.createElement('button');
    button.type = 'button';
    button.dataset.themeToggle = '';
    button.setAttribute('aria-pressed', darkNow() ? 'true' : 'false');
    button.textContent = label();
    Object.assign(button.style, {
        position: 'fixed',
        top: '12px',
        right: '16px',
        zIndex: '9999',
        border: '1px solid var(--color-hairline)',
        background: 'var(--color-ivory)',
        color: 'var(--color-ink)',
        fontSize: '13px',
        textTransform: 'uppercase',
        letterSpacing: '0.14em',
        padding: '10px 14px',
        minHeight: '44px',
        cursor: 'pointer',
    });
    button.addEventListener('click', () => {
        const next = darkNow() ? 'light' : 'dark';
        applyThemeWithSweep(next);
        button.textContent = label();
        button.setAttribute('aria-pressed', next === 'dark' ? 'true' : 'false');
        persist(next);

        // Best-effort cookie sync so a later public visit honours the choice.
        try {
            fetch('/set-theme?theme=' + encodeURIComponent(next), {
                credentials: 'same-origin',
            }).catch(() => {});
        } catch (e) {
            /* offline or blocked — localStorage still persists */
        }
    });
    document.body.appendChild(button);
})();

// Accessible tooltips (components/tooltip.blade.php). The tooltip text is
// `role="tooltip"` with a unique id; the trigger gets `aria-describedby`
// pointing at it so screen readers announce the hint with the control.
// Escape dismisses the focused tooltip.
(() => {
    document.querySelectorAll('[data-tooltip]').forEach((wrapper) => {
        const trigger = wrapper.querySelector('[data-tooltip-trigger] > *');
        const text = wrapper.querySelector('.tooltip-text');
        if (!trigger || !text || !text.id) return;

        trigger.setAttribute('aria-describedby', text.id);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const focused = document.activeElement;
        if (!focused) return;
        const wrapper = focused.closest('[data-tooltip]');
        if (wrapper) wrapper.querySelector('.tooltip-text')?.classList.remove('key-open');
    });
})();
