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

/* ------------------------------------------------------- calls and WhatsApp
 * Every phone and WhatsApp link, wherever it was drawn. The beacon leaves on
 * its own, so the call never waits for it.
 */
function initContactClicks() {
    const { contactTrack: url, token } = document.body.dataset;

    if (!url) {
        return;
    }

    document.addEventListener('click', (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[href^="tel:"], a[href*="//wa.me/"]') : null;

        if (link) {
            const type = link.protocol === 'tel:' ? 'phone' : 'whatsapp';
            navigator.sendBeacon?.(url, new URLSearchParams({ _token: token, type, path: location.pathname }));
        }
    });
}

/* ------------------------------------------------------------- cost auditor
 * Delegated, because Livewire draws the result after this file has run. The
 * click must never wait for tracking, so the beacon leaves on its own.
 */
function initCostAuditor() {
    window.addEventListener('boq-calculated', (event) => {
        window.dataLayer.push(event.detail.payload);
    });

    document.addEventListener('click', (event) => {
        const link = event.target instanceof Element ? event.target.closest('[data-audit-cta]') : null;

        if (!link) {
            return;
        }

        const { auditCode, leadTier, auditCta, track } = link.dataset;
        const value = Number(link.dataset.value);

        if (!navigator.sendBeacon?.(track)) {
            fetch(track, { method: 'POST', keepalive: true }).catch(() => {});
        }

        window.dataLayer.push({
            event: 'whatsapp_audit_lead',
            audit_code: auditCode,
            lead_tier: leadTier,
            value,
            currency: 'EGP',
            cta_type: auditCta,
        });

        if (typeof window.fbq === 'function') {
            window.fbq('track', 'Lead', { value, currency: 'EGP', content_name: 'BOQ Auditor', content_category: leadTier });
        }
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

/* ------------------------------------------------------------ projectFilters
 * The filter bar submits itself when a select changes. Without this the form
 * still works — the "show results" button inside <noscript> submits it — so
 * this only removes a click, never adds a capability.
 */
function initProjectFilters() {
    const form = document.querySelector('[data-project-filters]');

    if (!form) {
        return;
    }

    form.querySelectorAll('select').forEach((select) => {
        select.addEventListener('change', () => form.submit());
    });

    // The mobile sheet is the same form's controls in a different box, so
    // opening it needs no second source of truth.
    const open = form.querySelector('[data-filters-open]');
    const sheet = document.querySelector('[data-filters-sheet]');

    if (open && sheet) {
        open.addEventListener('click', () => {
            sheet.hidden = false;
            open.setAttribute('aria-expanded', 'true');
        });

        sheet.querySelectorAll('[data-filters-close]').forEach((close) => {
            close.addEventListener('click', () => {
                sheet.hidden = true;
                open.setAttribute('aria-expanded', 'false');
            });
        });
    }
}

/* ------------------------------------------------------------- galleryTabs
 * The case study's stage tabs. Every panel is in the HTML; this only toggles
 * `hidden`, so a visitor with no JavaScript sees all three stages stacked
 * rather than none of them.
 */
function initGalleryTabs() {
    const bar = document.querySelector('[data-gallery-tabs]');

    if (!bar) {
        return;
    }

    const tabs = Array.from(bar.querySelectorAll('[role="tab"]'));

    // Only now, with JavaScript running, is it true that the other panels
    // are hidden — so the panels are hidden here rather than in the markup,
    // and the per-stage headings that labelled them give way to the tabs.
    document.querySelectorAll('[data-stage-heading]').forEach((heading) => {
        heading.hidden = true;
    });

    tabs.forEach((tab, index) => {
        const panel = document.getElementById(tab.getAttribute('aria-controls'));

        if (panel) {
            panel.hidden = index !== 0;
        }
    });

    const select = (tab) => {
        tabs.forEach((other) => {
            const panel = document.getElementById(other.getAttribute('aria-controls'));
            const isOn = other === tab;

            other.setAttribute('aria-selected', String(isOn));
            other.classList.toggle('is-on', isOn);

            if (panel) {
                panel.hidden = !isOn;
            }
        });
    };

    tabs.forEach((tab) => {
        if (tab.disabled) {
            return;
        }

        tab.addEventListener('click', () => select(tab));

        // Arrow keys move between tabs, as the pattern expects.
        tab.addEventListener('keydown', (event) => {
            const step = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;

            if (step === 0) {
                return;
            }

            event.preventDefault();

            const usable = tabs.filter((one) => !one.disabled);
            const next = usable[(usable.indexOf(tab) + step + usable.length) % usable.length];

            next.focus();
            select(next);
        });
    });
}

/* -------------------------------------------------------------- beforeAfter
 * A range input stretched over the two images: the browser gives keyboard
 * support, touch and drag for free, and the only thing to compute is where
 * to clip the "before" layer.
 */
function initBeforeAfter() {
    document.querySelectorAll('[data-before-after]').forEach((box) => {
        const input = box.querySelector('[data-ba-input]');
        const clip = box.querySelector('[data-ba-clip]');
        const line = box.querySelector('[data-ba-line]');

        if (!input || !clip || !line) {
            return;
        }

        const isRtl = document.documentElement.dir === 'rtl';

        const move = () => {
            const value = Number(input.value);

            // In RTL the "before" layer starts at the other edge, so the clip
            // is mirrored — otherwise dragging right would reveal backwards.
            clip.style.clipPath = isRtl
                ? `inset(0 0 0 ${100 - value}%)`
                : `inset(0 ${100 - value}% 0 0)`;

            line.style.insetInlineStart = `${value}%`;
        };

        input.addEventListener('input', move);
        move();
    });
}

/* ------------------------------------------------------------------ lightbox
 * Opens a stage's photographs full screen. Built from the gallery already in
 * the page, so there is no second copy of the image list to keep in step.
 */
function initLightbox() {
    const buttons = Array.from(document.querySelectorAll('[data-lightbox]'));

    if (buttons.length === 0) {
        return;
    }

    let box = null;
    let current = [];
    let index = 0;
    let opener = null;

    const render = () => {
        const figure = current[index];

        box.querySelector('[data-lbx-slot]').innerHTML = figure
            ? figure.querySelector('.ph').outerHTML
            : '';

        box.querySelector('[data-lbx-count]').textContent = `${index + 1} / ${current.length}`;
    };

    const close = () => {
        box.remove();
        box = null;
        document.body.style.overflow = '';

        if (opener) {
            opener.focus();
        }
    };

    const step = (by) => {
        index = (index + by + current.length) % current.length;
        render();
    };

    const open = (button) => {
        opener = button;
        current = buttons.filter((one) => one.dataset.lightbox === button.dataset.lightbox);
        index = current.indexOf(button);

        box = document.createElement('div');
        box.className = 'lbx';
        box.setAttribute('role', 'dialog');
        box.setAttribute('aria-modal', 'true');
        box.innerHTML = `
            <div class="lbx-top">
                <span class="t-small" data-lbx-count></span>
                <button type="button" class="lbx-btn" data-lbx-close aria-label="${box.dataset.close || 'Close'}">✕</button>
            </div>
            <div class="lbx-main">
                <button type="button" class="lbx-btn lbx-side" data-lbx-prev aria-label="‹">‹</button>
                <div data-lbx-slot></div>
                <button type="button" class="lbx-btn lbx-side" data-lbx-next aria-label="›">›</button>
            </div>`;

        document.body.appendChild(box);
        document.body.style.overflow = 'hidden';
        render();

        box.querySelector('[data-lbx-close]').addEventListener('click', close);
        box.querySelector('[data-lbx-prev]').addEventListener('click', () => step(-1));
        box.querySelector('[data-lbx-next]').addEventListener('click', () => step(1));
        box.querySelector('[data-lbx-close]').focus();

        box.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') close();
            if (event.key === 'ArrowRight') step(1);
            if (event.key === 'ArrowLeft') step(-1);
        });
    };

    buttons.forEach((button) => button.addEventListener('click', () => open(button)));
}

/* ----------------------------------------------------------------- articleToc
 * Highlights the heading the reader is in, and draws the progress bar. Both
 * are decoration over a table of contents that is already complete HTML, and
 * both are skipped entirely under prefers-reduced-motion.
 */
function initArticleToc() {
    const links = Array.from(document.querySelectorAll('[data-toc] a'));
    const progress = document.querySelector('[data-reading-progress]');
    const article = document.querySelector('.art');

    const toggle = document.querySelector('[data-mtoc-toggle]');

    if (toggle) {
        const list = document.getElementById(toggle.getAttribute('aria-controls'));

        toggle.addEventListener('click', () => {
            const open = toggle.getAttribute('aria-expanded') === 'true';

            toggle.setAttribute('aria-expanded', String(!open));

            if (list) {
                list.hidden = open;
            }
        });
    }

    if (links.length === 0 || reducedMotion.matches) {
        return;
    }

    const targets = links
        .map((link) => document.getElementById(decodeURIComponent(link.hash.slice(1))))
        .filter(Boolean);

    if (targets.length > 0 && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                links.forEach((link) => {
                    link.classList.toggle(
                        'is-on',
                        decodeURIComponent(link.hash.slice(1)) === entry.target.id,
                    );
                });
            });
        }, { rootMargin: '-110px 0px -70% 0px' });

        targets.forEach((target) => observer.observe(target));
    }

    if (progress && article) {
        const update = () => {
            const top = article.offsetTop;
            const height = article.offsetHeight - window.innerHeight;
            const seen = height <= 0 ? 1 : (window.scrollY - top) / height;

            progress.style.width = `${Math.min(100, Math.max(0, seen * 100))}%`;
        };

        window.addEventListener('scroll', update, { passive: true });
        update();
    }
}

/* ---------------------------------------------------------------------- copy
 * "Copy link" on an article, "Copy number" on the auditor. The button says so itself for a moment; there is
 * no toast, because one more floating box is one more thing to dismiss.
 */
function initCopy() {
    // Delegated: the auditor's result is drawn after the page loads.
    document.addEventListener('click', async (event) => {
        const button = event.target instanceof Element ? event.target.closest('[data-copy]') : null;

        if (!button || button.dataset.copying) {
            return;
        }

        try {
            await navigator.clipboard.writeText(button.dataset.copy);
        } catch {
            return;
        }

        const original = button.innerHTML;

        button.dataset.copying = '1';
        button.textContent = button.dataset.copied || '';
        window.setTimeout(() => {
            button.innerHTML = original;
            delete button.dataset.copying;
        }, 1600);
    });
}

/* --------------------------------------------------------- quotation time
 * How long the customer had the page in front of them. The running total is
 * sent whenever they look away, which is the last moment a phone promises.
 */
function initQuotationTime() {
    const url = document.body.dataset.quotationView;

    if (!url) {
        return;
    }

    let total = 0;
    let since = document.visibilityState === 'visible' ? performance.now() : null;

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            since = performance.now();

            return;
        }

        if (since !== null) {
            total += performance.now() - since;
            since = null;
        }

        navigator.sendBeacon?.(url, new URLSearchParams({ seconds: String(Math.round(total / 1000)) }));
    });
}

/* --------------------------------------------------------- signature pad
 * One canvas, drawn at the screen's own resolution. The picture goes to the
 * Livewire component when a stroke ends, without a request of its own.
 */
function initSignaturePad() {
    const pad = document.querySelector('[data-sign-pad]');

    if (!pad) {
        return;
    }

    const context = pad.getContext('2d');
    const component = () => window.Livewire?.find(pad.closest('[wire\\:id]').getAttribute('wire:id'));
    let last = null;

    const reset = () => {
        const ratio = Math.min(window.devicePixelRatio || 1, 2);

        pad.width = Math.round(pad.clientWidth * ratio);
        pad.height = Math.round(pad.clientHeight * ratio);
        context.scale(ratio, ratio);
        context.lineWidth = 2.4;
        context.lineCap = 'round';
        context.lineJoin = 'round';
        context.strokeStyle = getComputedStyle(pad).color;
        context.fillStyle = context.strokeStyle;
    };

    const point = (event) => {
        const box = pad.getBoundingClientRect();

        return { x: event.clientX - box.left, y: event.clientY - box.top };
    };

    pad.addEventListener('pointerdown', (event) => {
        event.preventDefault();
        pad.setPointerCapture(event.pointerId);
        last = point(event);
        context.beginPath();
        context.arc(last.x, last.y, 1.2, 0, Math.PI * 2);
        context.fill();
    });

    pad.addEventListener('pointermove', (event) => {
        if (last === null) {
            return;
        }

        const next = point(event);

        context.beginPath();
        context.moveTo(last.x, last.y);
        context.lineTo(next.x, next.y);
        context.stroke();
        last = next;
    });

    ['pointerup', 'pointercancel'].forEach((name) => pad.addEventListener(name, () => {
        if (last === null) {
            return;
        }

        last = null;
        component()?.set('drawing', pad.toDataURL('image/png'), false);
    }));

    document.querySelector('[data-sign-clear]')?.addEventListener('click', () => {
        reset();
        component()?.set('drawing', '', false);
    });

    reset();
}

initTracking();
initQuotationTime();
initSignaturePad();
initContactClicks();
initCostAuditor();
initHeader();
initDropdowns();
initDrawer();
initSubNav();
initAreaSearch();
initLevelPicker();
initProjectFilters();
initGalleryTabs();
initBeforeAfter();
initLightbox();
initArticleToc();
initCopy();
initMotion();
