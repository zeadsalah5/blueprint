/*
 * Sends what is waiting, oldest first, one at a time.
 *
 * An item leaves the phone's store only after the server has said it is
 * recorded. Every item carries an id made here, so when an answer is lost on
 * the way back and the item goes twice, the server records it once.
 */
import * as store from './store.js';

const FIRST_WAIT = 5_000;
const LONGEST_WAIT = 300_000;

export function item(kind, data, { user, file = null, needs = null, label = '' }) {
    return { id: crypto.randomUUID(), kind, data, user, file, needs, label, at: new Date().toISOString(), refused: null };
}

const token = () => decodeURIComponent(document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1] ?? '');

export class Outbox {
    /**
     * @param {() => Promise<'ready'|'offline'|'signedOut'>} connect Refreshes the session.
     * @param {(entry: object) => void} recorded Called when the server has an item.
     * @param {(state: object) => void} changed Called whenever there is something new to draw.
     */
    constructor({ connect, user, recorded, changed }) {
        this.connect = connect;
        this.user = user;
        this.recorded = recorded;
        this.changed = changed;
        this.state = 'idle';
        this.wait = FIRST_WAIT;
        this.timer = null;
    }

    async add(items) {
        await store.add(items);
        await this.tell();
        this.send();
    }

    async mine() {
        return (await store.all()).filter((entry) => entry.user === this.user());
    }

    async tell(state = this.state) {
        this.state = state;
        this.changed({ state, items: await this.mine() });
    }

    /** Asks the phone to let only one tab send, so nothing goes twice at once. */
    send() {
        clearTimeout(this.timer);

        if (!navigator.locks) {
            this.running ??= this.drain().finally(() => { this.running = null; });

            return this.running;
        }

        return navigator.locks.request('field-outbox', { ifAvailable: true }, (lock) => (lock ? this.drain() : null));
    }

    async drain() {
        const connection = await this.connect();

        if (connection !== 'ready') {
            await this.tell(connection);

            if (connection === 'offline') {
                this.later();
            }

            return;
        }

        for (;;) {
            const items = await this.mine();
            const refused = new Set(items.filter((entry) => entry.refused).map((entry) => entry.id));
            // A photo cannot go before the report it belongs to.
            const next = items.find((entry) => !entry.refused && !refused.has(entry.needs));

            if (!next) {
                this.wait = FIRST_WAIT;
                await this.tell('idle');

                return;
            }

            await this.tell('sending');
            const result = await this.post(next);

            if (result.done) {
                this.wait = FIRST_WAIT;
                await this.recorded(next);
                await store.remove([next.seq]);
            } else if (result.refused) {
                await store.update({ ...next, refused: result.refused });
            } else {
                await this.tell(result.state);

                if (result.state === 'offline') {
                    this.later();
                }

                return;
            }
        }
    }

    async post(entry) {
        const body = new FormData();
        body.append('id', entry.id);
        body.append('kind', entry.kind);
        body.append('data', JSON.stringify(entry.data));

        if (entry.file) {
            body.append('file', entry.file, 'photo.jpg');
        }

        let response;

        try {
            response = await fetch('/field/sync', {
                method: 'POST',
                body,
                headers: { Accept: 'application/json', 'X-XSRF-TOKEN': token() },
                signal: AbortSignal.timeout(120_000),
            });
        } catch {
            return { state: 'offline' };
        }

        if (response.ok) {
            // A phone network's own sign-in page also answers 200.
            const answer = await response.json().catch(() => null);

            return answer && 'recorded' in answer ? { done: true } : { state: 'offline' };
        }

        if (response.status === 401 || response.status === 419) {
            return { state: 'signedOut' };
        }

        // Closed for maintenance, busy, or broken: ours to fix, theirs to retry.
        if (response.status >= 500 || [404, 408, 425, 429].includes(response.status)) {
            return { state: 'offline' };
        }

        const answer = await response.json().catch(() => ({}));

        return { refused: answer.message || String(response.status) };
    }

    later() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.send(), this.wait);
        this.wait = Math.min(this.wait * 2, LONGEST_WAIT);
    }

    /** The connection is back, or someone pressed the button. */
    now() {
        this.wait = FIRST_WAIT;

        return this.send();
    }

    async retry(id) {
        const entry = (await this.mine()).find((one) => one.id === id);

        if (entry) {
            await store.update({ ...entry, refused: null });
            await this.now();
        }
    }

    async discard(id) {
        const items = await this.mine();
        await store.remove(items.filter((one) => one.id === id || one.needs === id).map((one) => one.seq));
        await this.tell();
    }
}
