import { useAlert } from './useAlert.js';

const LEAVE_QUESTION = 'Perubahan belum disimpan. Tinggalkan halaman ini?';

let activeGuard = null;
let isAsking = false;
let skipNextPopstate = false;

/**
 * Asks whether to leave a page with unsaved changes. Uses SweetAlert like the rest of the app, and the browser's own
 * dialog only when SweetAlert cannot be loaded. While a question is open, further attempts to leave are refused.
 *
 * @returns {Promise<boolean>}
 */
export async function confirmLeave() {
    if (isAsking) return false;
    isAsking = true;

    try {
        const confirmed = await useAlert().confirm({
            title: 'Perubahan belum disimpan',
            text: 'Perubahan yang Anda buat akan hilang jika meninggalkan halaman ini.',
            icon: 'warning',
            confirmButtonText: 'Ya, Tinggalkan',
            cancelButtonText: 'Tetap di Sini',
            confirmButtonColor: '#d33',
            cancelButtonColor: '#5548e8',
            reverseButtons: true,
        });

        return confirmed === null ? window.confirm(LEAVE_QUESTION) : confirmed;
    } finally {
        isAsking = false;
    }
}

export function setUnsavedHistoryGuard(guard) {
    activeGuard = guard;
    return () => {
        if (activeGuard === guard) activeGuard = null;
    };
}

/**
 * Back and forward with unsaved changes: the page is put back first, and the browser only moves on once leaving is
 * confirmed.
 */
export function installUnsavedHistoryGuard(confirm = confirmLeave) {
    window.addEventListener('popstate', event => {
        if (skipNextPopstate) {
            skipNextPopstate = false;
            return;
        }

        const state = activeGuard?.();
        if (!state) return;

        event.stopImmediatePropagation();
        window.history.pushState(state.historyState, '', state.url);

        confirm().then(confirmed => {
            if (!confirmed) return;
            skipNextPopstate = true;
            window.history.back();
        });
    }, true);
}
