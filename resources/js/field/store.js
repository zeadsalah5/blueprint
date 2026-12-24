/*
 * What the phone remembers: things waiting to be sent, and the last list of
 * projects. IndexedDB, because it is the only store that holds photos and
 * outlives the page.
 */
let opening = null;

function open() {
    opening ??= new Promise((resolve, reject) => {
        const request = indexedDB.open('field', 1);
        request.onupgradeneeded = () => {
            request.result.createObjectStore('outbox', { keyPath: 'seq', autoIncrement: true });
            request.result.createObjectStore('kept');
        };
        request.onsuccess = () => {
            // Another tab with a newer version has to be able to upgrade.
            request.result.onversionchange = () => request.result.close();
            resolve(request.result);
        };
        request.onerror = () => {
            opening = null;
            reject(request.error);
        };
    });

    return opening;
}

/** Runs in one transaction and settles when it is on disk, not when it was asked for. */
async function run(store, mode, work) {
    const db = await open();

    return new Promise((resolve, reject) => {
        const transaction = db.transaction(store, mode, { durability: 'strict' });
        const request = work(transaction.objectStore(store));
        transaction.oncomplete = () => resolve(request?.result);
        transaction.onabort = () => reject(transaction.error);
        transaction.onerror = () => reject(transaction.error);
    });
}

/** All of them or none: a report must not be kept without its photos. */
export const add = (items) => run('outbox', 'readwrite', (store) => { items.forEach((item) => store.add(item)); });
export const all = () => run('outbox', 'readonly', (store) => store.getAll());
export const update = (item) => run('outbox', 'readwrite', (store) => store.put(item));
export const remove = (seqs) => run('outbox', 'readwrite', (store) => { seqs.forEach((seq) => store.delete(seq)); });

export const keep = (key, value) => run('kept', 'readwrite', (store) => store.put(value, key));
export const kept = (key) => run('kept', 'readonly', (store) => store.get(key));
export const forget = (key) => run('kept', 'readwrite', (store) => store.delete(key));
