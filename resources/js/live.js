/*
 * Live updates for the portal and the panels.
 *
 * The only file that knows how an update reaches the browser (ADR 21). An
 * element says what it wants to hear:
 *
 *     <div data-live="project.01J..." data-live-cursor="12" data-live-wait="15">
 *
 * and every update arrives on it as a bubbling `live` event, with the name in
 * `detail.event`. A socket driver replaces this file and nothing else.
 */
const listening = new WeakSet();

function listen(element) {
    if (listening.has(element)) {
        return;
    }

    listening.add(element);

    let cursor = Number(element.dataset.liveCursor || 0);
    let wait = Number(element.dataset.liveWait || 0);
    let failures = 0;
    let timer = null;
    let asking = false;

    const later = () => {
        clearTimeout(timer);

        // Nobody is looking at a hidden page, and the host counts every request.
        if (wait > 0 && !document.hidden) {
            timer = setTimeout(ask, wait * 1000 * Math.min(2 ** failures, 8));
        }
    };

    async function ask() {
        if (!element.isConnected) {
            document.removeEventListener('visibilitychange', wake);

            return;
        }

        if (asking) {
            return;
        }

        asking = true;

        try {
            const response = await fetch(`/live/${encodeURIComponent(element.dataset.live)}?since=${cursor}`, {
                headers: { Accept: 'application/json' },
            });

            // Signed out, or no longer allowed: asking again will not help.
            if (response.status === 401 || response.status === 403 || response.status === 404) {
                wait = 0;

                return;
            }

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            const answer = await response.json();
            cursor = answer.cursor;
            wait = answer.wait;
            failures = 0;

            for (const update of answer.events) {
                element.dispatchEvent(new CustomEvent('live', { bubbles: true, detail: update }));
            }
        } catch {
            failures += 1;
        } finally {
            asking = false;
            later();
        }
    }

    function wake() {
        if (document.hidden) {
            clearTimeout(timer);
        } else if (wait > 0) {
            ask();
        }
    }

    document.addEventListener('visibilitychange', wake);
    later();
}

function scan() {
    document.querySelectorAll('[data-live]').forEach(listen);
}

scan();
document.addEventListener('livewire:navigated', scan);
