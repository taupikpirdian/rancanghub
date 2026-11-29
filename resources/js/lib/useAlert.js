import { loadDashboardScript } from './dashboardAssets.js';

const SWEETALERT_SRC = '/assets/js/sweetalert.js';
const PRIMARY_COLOR = '#5548e8';
const DANGER_COLOR = '#d33';

/**
 * Loads SweetAlert (cached by loadDashboardScript, so it is downloaded once and
 * retried after a failure) and shows a popup. The bundle injects its own CSS.
 */
async function fire(options) {
    await loadDashboardScript(SWEETALERT_SRC);
    return window.Swal.fire(options);
}

/**
 * Shared SweetAlert popups. None of these throw: when SweetAlert cannot be
 * loaded they resolve to false (or null for confirm) so each page can decide
 * its own fallback.
 */
export function useAlert() {
    /** @returns {Promise<boolean>} false when SweetAlert could not be loaded */
    async function success(message, { title = 'Berhasil' } = {}) {
        try {
            await fire({
                title,
                text: message,
                icon: 'success',
                confirmButtonText: 'Tutup',
                confirmButtonColor: PRIMARY_COLOR,
            });
            return true;
        } catch {
            return false;
        }
    }

    /** @returns {Promise<boolean>} false when SweetAlert could not be loaded */
    async function error(message, { title = 'Terjadi Kesalahan' } = {}) {
        try {
            await fire({
                title,
                text: message,
                icon: 'error',
                confirmButtonText: 'Tutup',
                confirmButtonColor: PRIMARY_COLOR,
            });
            return true;
        } catch {
            return false;
        }
    }

    /** @returns {Promise<boolean|null>} the user's answer, or null when SweetAlert could not be loaded */
    async function confirm({
        title,
        text,
        confirmButtonText = 'Ya, hapus',
        cancelButtonText = 'Batal',
        icon = 'warning',
        confirmButtonColor = DANGER_COLOR,
        cancelButtonColor,
        ...rest
    } = {}) {
        try {
            const options = {
                title,
                text,
                icon,
                showCancelButton: true,
                confirmButtonText,
                cancelButtonText,
                confirmButtonColor,
                ...rest,
            };
            if (cancelButtonColor) {
                options.cancelButtonColor = cancelButtonColor;
            }
            const result = await fire(options);
            return Boolean(result.isConfirmed);
        } catch {
            return null;
        }
    }

    return { success, error, confirm };
}
