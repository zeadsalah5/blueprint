/*
 * The customer's portal: live updates, and photos made smaller before they
 * are sent.
 *
 * A phone's own photo is slow to upload and takes the server more memory to
 * open than it may have. An `input[data-shrink]` hands Livewire the smaller
 * copy in its place.
 */
import './live.js';
import { shrink } from './field/photo.js';

const ready = new WeakSet();

document.addEventListener('change', async (event) => {
    const input = event.target;

    if (!input.matches?.('input[type="file"][data-shrink]') || input.files.length !== 1 || ready.delete(input)) {
        return;
    }

    event.stopImmediatePropagation();
    input.dispatchEvent(new CustomEvent('shrinking', { bubbles: true }));

    try {
        const files = new DataTransfer();
        files.items.add(new File([await shrink(input.files[0])], 'photo.jpg', { type: 'image/jpeg' }));
        input.files = files.files;
    } catch {
        // The browser cannot open it. The server has the last word on the original.
    }

    ready.add(input);
    input.dispatchEvent(new Event('change', { bubbles: true }));
}, true);
