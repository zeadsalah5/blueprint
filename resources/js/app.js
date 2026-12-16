/*
 * The public site's behaviour.
 *
 * Plain JavaScript, no framework. Everything here is progressive enhancement:
 * the header, both dropdowns, the drawer's links, the FAQ, the carousel and
 * the area list all work with this file absent, because the markup is already
 * complete and `<details>` and scroll-snap are native. The script only adds
 * the compaction, the overlays, the filtering and the analytics events.
 *
 * No Alpine and no Livewire on the public site (ADR 38): a few toggles do not
 * justify shipping a runtime to every visitor on a phone, and the Core Web
 * Vitals budget for INP is spent on nothing else here. Livewire arrives with
 * the quote wizard in phase 04, where a server round trip is the point.
 */

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

/* ------------------------------------------------------------------ dataLayer
 * Every CTA carries `data-event`. `generate_lead` is deliberately not emitted
 * here: it fires only after a lead row is committed (CLAUDE.md), which is
 * phase 04's job, not a click handler's.
 */
function initTracking() {
    window.dataLayer = window.dataLayer || [];

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target.closest('[data-event]') : null;

        if (!target) {
            return;
        }

        window.dataLayer.push({
            event: target.dataset.event,
            link_url: target.getAttribute('href') || null,
            link_text: (target.textContent || '').trim().slice(0, 80),
        });
    });
}

/* ------------------------------------------------------------- sticky header
 * 80px tall, 68 after 24px of scroll. Read inside requestAnimationFrame so a
 * fast scroll cannot queue a layout read per event.
 */
function initHeader() {
    const header = document.querySelector('[data-header]');

    if (!header) {
        return;
    }

    let ticking = false;

    const update = () => {
        header.classList.toggle('is-scrolled', window.scrollY > 24);
        ticking = false;
    };

    update();

    window.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    }, { passive: true });
}

/* ------------------------------------------------------------------ dropdowns
 * Hover opens them on a pointer, click opens them anywhere, Escape closes, and
 * `aria-expanded` always matches what is on screen.
 */
function initDropdowns() {
    const wrappers = Array.from(document.querySelectorAll('[data-dropdown]'));

    const closeAll = (except) => {
        wrappers.forEach((wrapper) => {
            if (wrapper === except) {
                return;
            }

            wrapper.querySelector('[data-dropdown-panel]')?.setAttribute('hidden', '');
            wrapper.querySelector('[data-dropdown-toggle]')?.setAttribute('aria-expanded', 'false');
        });
    };

    wrappers.forEach((wrapper) => {
        const toggle = wrapper.querySelector('[data-dropdown-toggle]');
        const panel = wrapper.querySelector('[data-dropdown-panel]');

        if (!toggle || !panel) {
            return;
        }

        const open = () => {
            closeAll(wrapper);
            panel.removeAttribute('hidden');
            toggle.setAttribute('aria-expanded', 'true');
        };

        const close = () => {
            panel.setAttribute('hidden', '');
            toggle.setAttribute('aria-expanded', 'false');
        };

        toggle.addEventListener('click', () => {
            toggle.getAttribute('aria-expanded') === 'true' ? close() : open();
        });

        wrapper.addEventListener('mouseenter', open);
        wrapper.addEventListener('mouseleave', close);
        wrapper.addEventListener('focusout', (event) => {
            if (!wrapper.contains(event.relatedTarget)) {
                close();
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAll(null);
        }
    });

    document.addEventListener('click', (event) => {
        if (event.target instanceof Element && !event.target.closest('[data-dropdown]')) {
            closeAll(null);
        }
    });
}

/* --------------------------------------------------------------------- drawer
 * A real modal dialog: focus moves in, Tab is trapped, Escape closes, and
 * focus returns to the button that opened it.
 */
function initDrawer() {
    const drawer = document.querySelector('[data-drawer]');
    const scrim = document.querySelector('[data-drawer-scrim]');
    const opener = document.querySelector('[data-drawer-open]');

    if (!drawer || !scrim || !opener) {
        return;
    }

    const focusable = () => Array.from(
        drawer.querySelectorAll('a[href], button:not([disabled]), input, select, [tabindex]:not([tabindex="-1"])'),
    ).filter((element) => element.offsetParent !== null);

    const open = () => {
        drawer.removeAttribute('hidden');
        scrim.removeAttribute('hidden');
        opener.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
        focusable()[0]?.focus();
    };

    const close = () => {
        drawer.setAttribute('hidden', '');
        scrim.setAttribute('hidden', '');
        opener.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        opener.focus();
    };

    opener.addEventListener('click', open);
    scrim.addEventListener('click', close);
    drawer.querySelectorAll('[data-drawer-close]').forEach((button) => {
        button.addEventListener('click', close);
    });

    drawer.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const items = focusable();

        if (items.length === 0) {
            return;
        }

        const first = items[0];
        const last = items[items.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    // A width change can leave the drawer open on a layout that has no button
    // to close it with.
    window.matchMedia('(min-width: 1181px)').addEventListener('change', (event) => {
        if (event.matches && !drawer.hasAttribute('hidden')) {
            close();
        }
    });
}

/* ---------------------------------------------------------------- sub-navigation
 * Marks the section currently on screen. IntersectionObserver rather than a
 * scroll handler, so it costs nothing while the visitor is reading.
 */
function initSubNav() {
    const nav = document.querySelector('[data-subnav]');

    if (!nav || !('IntersectionObserver' in window)) {
        return;
    }

    const links = Array.from(nav.querySelectorAll('[data-subnav-link]'));
    const sections = links
        .map((link) => document.querySelector(link.getAttribute('href')))
        .filter(Boolean);

    if (sections.length === 0) {
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            links.forEach((link) => {
                link.classList.toggle('is-on', link.getAttribute('href') === `#${entry.target.id}`);
            });
        });
    }, { rootMargin: '-160px 0px -70% 0px' });

    sections.forEach((section) => observer.observe(section));
}

/* ----------------------------------------------------------------- area search
 * Filters a list that is already in the page. No endpoint and no request per
 * keystroke: twenty-odd area names weigh less than one round trip, and the
 * links still work with the script absent.
 */
function initAreaSearch() {
    const root = document.querySelector('[data-area-search]');

    if (!root) {
        return;
    }

    const input = root.querySelector('[data-area-search-input]');
    const results = root.querySelector('[data-area-search-results]');
    const empty = root.querySelector('[data-area-search-empty]');

    if (!input || !results) {
        return;
    }

    const options = Array.from(results.querySelectorAll('[data-area-name]'));

    const update = () => {
        const query = input.value.trim().toLowerCase();

        if (query === '') {
            results.setAttribute('hidden', '');
            input.setAttribute('aria-expanded', 'false');
            return;
        }

        let shown = 0;

        options.forEach((option) => {
            const match = option.dataset.areaName.toLowerCase().includes(query);
            option.hidden = !match;
            if (match) {
                shown += 1;
            }
        });

        empty?.toggleAttribute('hidden', shown > 0);
        results.removeAttribute('hidden');
        input.setAttribute('aria-expanded', 'true');
    };

    input.addEventListener('input', update);

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            input.value = '';
            update();
        }
    });

    document.addEventListener('click', (event) => {
        if (event.target instanceof Element && !root.contains(event.target)) {
            results.setAttribute('hidden', '');
            input.setAttribute('aria-expanded', 'false');
        }
    });
}

/* ------------------------------------------------------------------ level picker
 * Picking a finishing level on a service page updates the label beside the
 * quote button. Nothing is submitted here — phase 04 owns the lead.
 */
function initLevelPicker() {
    const group = document.querySelector('[data-level-group]');
    const label = document.querySelector('[data-level-selected]');

    if (!group || !label) {
        return;
    }

    const buttons = Array.from(group.querySelectorAll('[data-level-pick]'));

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            buttons.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
            label.textContent = button.dataset.levelName || '';
        });
    });
}

/* ---------------------------------------------------------------------- reveal
 * The scroll reveal is CSS (`animation-timeline: view()`) wherever the browser
 * supports it. Where it does not, nothing animates — content is never hidden
 * behind an animation, so a browser without it simply shows the page.
 */
function initMotion() {
    if (reducedMotion.matches) {
        document.documentElement.style.scrollBehavior = 'auto';
    }
}

initTracking();
initHeader();
initDropdowns();
initDrawer();
initSubNav();
initAreaSearch();
initLevelPicker();
initMotion();
