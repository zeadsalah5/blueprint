/*
 * The site supervisor's app.
 *
 * One page, no framework: it has to open and work with no connection, which a
 * page drawn by the server cannot. The markup is in <template> elements in
 * field/app.blade.php; this file fills them in.
 */
import { item, Outbox } from './field/outbox.js';
import { shrink } from './field/photo.js';
import * as store from './field/store.js';

const MOST_PHOTOS = 20;
const words = JSON.parse(document.getElementById('words').textContent);
const screen = document.getElementById('screen');
const bar = document.getElementById('bar');

let me = null;
let projects = [];
let waiting = [];
let state = 'idle';
let photos = [];

const say = (key, values = {}) => Object.entries(values).reduce((text, [name, value]) => text.replace(`:${name}`, value), words[key] ?? key);
const time = (iso) => new Date(iso).toLocaleTimeString('ar-EG', { hour: 'numeric', minute: '2-digit', timeZone: 'Africa/Cairo' });
const day = (iso) => new Date(iso).toLocaleDateString('en-CA', { timeZone: 'Africa/Cairo' });
const today = () => day(new Date().toISOString());

function stamp(name) {
    return document.getElementById(`t-${name}`).content.firstElementChild.cloneNode(true);
}

/** Text only: everything here was typed by a person somewhere. */
function fill(node, values) {
    for (const [name, value] of Object.entries(values)) {
        node.querySelectorAll(`[data-text="${name}"]`).forEach((target) => {
            target.textContent = value ?? '';
            target.hidden = value === null || value === undefined || value === '';
        });
    }

    return node;
}

/* ------------------------------------------------------------- connection */
async function connect() {
    let response;

    try {
        response = await fetch('/field/data', { headers: { Accept: 'application/json' }, signal: AbortSignal.timeout(20_000) });
    } catch {
        return 'offline';
    }

    if (response.status === 401) {
        return 'signedOut';
    }

    const answer = response.ok ? await response.json().catch(() => null) : null;

    if (!answer?.user) {
        return 'offline';
    }

    const before = JSON.stringify([me, projects]);
    me = answer.user;
    projects = answer.projects;
    await store.keep('data', { user: me, projects });

    if (before !== JSON.stringify([me, projects]) && route().name !== 'form') {
        draw();
    }

    return 'ready';
}

const outbox = new Outbox({
    connect,
    user: () => me?.id ?? null,
    // The list here is older than what was just sent. Without this the app would
    // ask for a check-in that has already been recorded.
    async recorded(entry) {
        const project = projects.find((one) => one.id === entry.data.project);

        if (!project) {
            return;
        }

        if (entry.kind === 'check_in') {
            project.checkedInAt = entry.at;
        } else if (entry.kind === 'report') {
            project.reportedAt = entry.at;

            for (const { id, progress } of entry.data.phases) {
                const phase = project.phases.find((one) => one.id === id);

                if (phase) {
                    phase.progress = progress;
                }
            }
        }

        await store.keep('data', { user: me, projects });
    },
    changed(now) {
        state = now.state;
        waiting = now.items;
        drawBar();

        // Never redraw a form somebody is typing in.
        if (route().name !== 'form') {
            draw();
        }
    },
});

/* ---------------------------------------------------------------- drawing */
function route() {
    const [name = '', id = '', form = ''] = location.hash.replace(/^#\/?/, '').split('/');

    if (name === 'waiting') {
        return { name: 'waiting' };
    }

    return name === 'project' ? { name: form ? 'form' : 'project', id, form } : { name: 'home' };
}

function drawBar() {
    const refused = waiting.filter((entry) => entry.refused).length;
    const count = waiting.length;
    const signedOut = state === 'signedOut';
    let text = '';
    let tone = 'ok';

    if (signedOut) {
        text = say(count ? 'signedOutWaiting' : 'signedOut', { count });
        tone = 'warn';
    } else if (refused) {
        text = say('refusedCount', { count: refused });
        tone = 'bad';
    } else if (count) {
        text = say(state === 'sending' ? 'sending' : 'waitingCount', { count });
        tone = state === 'sending' ? 'ok' : 'warn';
    } else if (state === 'offline') {
        text = say('offline');
        tone = 'warn';
    }

    bar.hidden = text === '';
    bar.dataset.tone = tone;
    bar.querySelector('[data-text="message"]').textContent = text;
    bar.querySelector('[data-do="sign-in"]').hidden = !signedOut;
    bar.querySelector('[data-do="waiting"]').hidden = signedOut || !count;
}

const average = (phases) => (phases.length ? Math.round(phases.reduce((sum, phase) => sum + phase.progress, 0) / phases.length) : 0);

/** When it was last done today, if it was. Waiting to be sent counts: the supervisor did it. */
function doneAt(project, kind) {
    const here = waiting.filter((entry) => entry.kind === kind && entry.data.project === project.id).map((entry) => entry.at);
    const there = kind === 'check_in' ? project.checkedInAt : project.reportedAt;

    return [...here, there].filter((at) => at && day(at) === today()).pop() ?? null;
}

function drawHome() {
    const view = stamp('home');
    const list = view.querySelector('[data-list]');
    fill(view, { hello: me ? say('hello', { name: me.name }) : say('app') });
    view.querySelector('[data-empty]').hidden = projects.length > 0;

    for (const project of projects) {
        const card = stamp('project-card');
        const checked = doneAt(project, 'check_in');
        const progress = average(project.phases);
        card.href = `#/project/${project.id}`;
        fill(card, {
            name: project.name,
            place: project.place,
            progress: `${progress}%`,
            status: checked ? say('checkedIn', { time: time(checked) }) : say('notCheckedIn'),
        });
        card.querySelector('[data-meter]').value = progress;
        list.append(card);
    }

    return view;
}

function drawProject(project) {
    const view = stamp('project');
    const checked = doneAt(project, 'check_in');
    const button = view.querySelector('[data-do="check-in"]');
    fill(view, {
        name: project.name,
        place: project.place,
        status: checked ? say('checkedIn', { time: time(checked) }) : say('notCheckedIn'),
        reported: doneAt(project, 'report') ? say('reported') : null,
    });
    button.hidden = Boolean(checked);
    view.querySelectorAll('[data-form]').forEach((link) => { link.href = `#/project/${project.id}/${link.dataset.form}`; });

    for (const phase of project.phases) {
        const row = stamp('phase');
        fill(row, { name: phase.name, progress: `${phase.progress}%` });
        row.querySelector('[data-meter]').value = phase.progress;
        view.querySelector('[data-phases]').append(row);
    }

    return view;
}

function drawForm(project, name) {
    const view = stamp(`form-${name}`);
    fill(view, { name: project.name });
    view.querySelector('[data-back]').href = `#/project/${project.id}`;
    view.dataset.project = project.id;

    for (const phase of name === 'report' ? project.phases : []) {
        const row = stamp('phase-input');
        const input = row.querySelector('input');
        fill(row, { name: phase.name, progress: `${phase.progress}%` });
        input.value = phase.progress;
        input.dataset.phase = phase.id;
        input.dataset.was = phase.progress;
        input.setAttribute('aria-label', phase.name);
        view.querySelector('[data-phases]').append(row);
    }

    return view;
}

function drawWaiting() {
    const view = stamp('waiting');
    view.querySelector('[data-empty]').hidden = waiting.length > 0;
    view.querySelector('[data-do="send-now"]').hidden = waiting.length === 0;

    for (const entry of waiting) {
        const row = stamp('waiting-row');
        fill(row, {
            kind: say(`kind.${entry.kind}`),
            label: say('label', { name: entry.label, time: time(entry.at) }),
            state: entry.refused ? entry.refused : say('kept'),
        });
        row.classList.toggle('is-refused', Boolean(entry.refused));
        row.querySelector('[data-actions]').hidden = !entry.refused;
        row.querySelectorAll('[data-id]').forEach((button) => { button.dataset.id = entry.id; });
        view.querySelector('[data-list]').append(row);
    }

    return view;
}

function draw() {
    const at = route();
    const project = projects.find((one) => one.id === at.id);
    let view;

    if (at.name === 'waiting') {
        view = drawWaiting();
    } else if (project && at.name === 'project') {
        view = drawProject(project);
    } else if (project && at.name === 'form' && document.getElementById(`t-form-${at.form}`)) {
        view = drawForm(project, at.form);
    } else {
        view = drawHome();
    }

    screen.replaceChildren(view);
}

/* ----------------------------------------------------------------- photos */
function clearPhotos() {
    photos.forEach((photo) => URL.revokeObjectURL(photo.url));
    photos = [];
}

function drawPhotos() {
    const list = screen.querySelector('[data-photos]');

    list?.replaceChildren(...photos.map((photo, index) => {
        const tile = stamp('photo');
        tile.querySelector('img').src = photo.url;
        tile.querySelector('button').dataset.index = index;

        return tile;
    }));
}

async function choosePhotos(input) {
    const error = screen.querySelector('[data-error]');
    const files = [...input.files];
    input.value = '';
    error.hidden = true;

    for (const file of files) {
        if (photos.length >= MOST_PHOTOS) {
            error.textContent = say('tooManyPhotos', { count: MOST_PHOTOS });
            error.hidden = false;
            break;
        }

        try {
            // One at a time: ten full-size photos in memory close the tab on a cheap phone.
            const blob = await shrink(file);
            photos.push({ blob, url: URL.createObjectURL(blob) });
            drawPhotos();
        } catch {
            error.textContent = say('badPhoto');
            error.hidden = false;
        }
    }
}

/* ----------------------------------------------------------------- saving */
async function submit(form) {
    const project = projects.find((one) => one.id === form.dataset.project);
    const error = form.querySelector('[data-error]');
    const button = form.querySelector('[type="submit"]');
    const values = Object.fromEntries([...new FormData(form)].map(([key, value]) => [key, String(value).trim()]));
    const with_ = { user: me.id, label: project.name };
    const base = { project: project.id, at: new Date().toISOString(), day: today() };
    const kind = form.dataset.kind;
    let main;

    if (kind === 'report') {
        const phases = [...form.querySelectorAll('[data-phase]')]
            .filter((input) => input.value !== input.dataset.was)
            .map((input) => ({ id: input.dataset.phase, progress: Number(input.value) }));

        if (!values.note && !photos.length && !phases.length) {
            error.textContent = say('emptyReport');
            error.hidden = false;

            return;
        }

        main = item(kind, { ...base, note: values.note, phases }, with_);
    } else {
        main = item(kind, { ...base, ...values }, with_);
    }

    const attached = photos.map((photo, index) => item('photo', { project: project.id, parent: main.id, position: index }, { ...with_, file: photo.blob, needs: main.id }));
    button.disabled = true;

    try {
        await outbox.add([main, ...attached]);
    } catch {
        // Usually a full phone. The form stays as it is.
        error.textContent = say('notKept');
        error.hidden = false;
        button.disabled = false;

        return;
    }

    clearPhotos();
    location.hash = `#/project/${project.id}`;
}

async function signOut() {
    if (waiting.length && !confirm(say('signOutWaiting', { count: waiting.length }))) {
        return;
    }

    const token = decodeURIComponent(document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1] ?? '');

    try {
        await fetch('/field/logout', { method: 'POST', headers: { 'X-XSRF-TOKEN': token, Accept: 'text/html' } });
    } catch {
        alert(say('signOutOffline'));

        return;
    }

    // The list holds customers' addresses. What is waiting stays, for the next sign-in.
    await store.forget('data');
    location.href = '/field/login';
}

/* ----------------------------------------------------------------- events */
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-do]');

    if (!button) {
        return;
    }

    const project = projects.find((one) => one.id === route().id);

    switch (button.dataset.do) {
        case 'check-in':
            button.disabled = true;
            outbox.add([item('check_in', { project: project.id, at: new Date().toISOString() }, { user: me.id, label: project.name })])
                .catch(() => { button.disabled = false; alert(say('notKept')); });
            break;
        case 'send-now': outbox.now(); break;
        case 'retry': outbox.retry(button.dataset.id); break;
        case 'discard': if (confirm(say('discardSure'))) outbox.discard(button.dataset.id); break;
        case 'remove-photo':
            URL.revokeObjectURL(photos.splice(Number(button.dataset.index), 1)[0].url);
            drawPhotos();
            break;
        case 'sign-out': signOut(); break;
    }
});

document.addEventListener('input', (event) => {
    if (event.target.matches('[data-phase]')) {
        event.target.closest('[data-row]').querySelector('[data-text="progress"]').textContent = `${event.target.value}%`;
    }
});

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-choose]')) {
        choosePhotos(event.target);
    }
});

document.addEventListener('submit', (event) => {
    event.preventDefault();
    submit(event.target);
});

window.addEventListener('hashchange', () => {
    clearPhotos();
    draw();
    window.scrollTo(0, 0);
    screen.querySelector('h1')?.focus();
});

window.addEventListener('online', () => outbox.now());
document.addEventListener('visibilitychange', () => { if (!document.hidden) outbox.now(); });

/* ------------------------------------------------------------------ start */
async function start() {
    const last = await store.kept('data');
    me = last?.user ?? null;
    projects = last?.projects ?? [];
    await outbox.tell();
    draw();
    outbox.now();
    // Otherwise a phone short of space may clear the reports to make room.
    navigator.storage?.persist?.();
    navigator.serviceWorker?.register('/field/sw.js', { scope: '/field/' });
}

start();
