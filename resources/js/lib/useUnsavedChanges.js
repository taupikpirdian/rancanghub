import { onBeforeUnmount, onMounted, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { confirmLeave, setUnsavedHistoryGuard } from './unsavedHistoryGuard';

/**
 * Warns before leaving a page while the form has unsaved changes: a SweetAlert for links, menus, tabs and back or
 * forward, and the browser's own dialog for a reload or closing the tab, which cannot be styled.
 */
export function useUnsavedChanges(form, modalMode) {
    let allowNextVisit = false;
    let stopBefore = null;
    let stopHistory = null;
    let guardedState = null;
    let guardedUrl = null;

    watch(() => Boolean(modalMode.value && form.isDirty), isDirty => {
        if (isDirty) {
            guardedState = window.history.state;
            guardedUrl = window.location.href;
        }
    });

    function warnBeforeUnload(event) {
        if (!modalMode.value || !form.isDirty || form.processing) return;
        event.preventDefault();
        event.returnValue = '';
    }

    onMounted(() => {
        guardedState = window.history.state;
        guardedUrl = window.location.href;
        stopBefore = router.on('before', event => {
            const visit = event.detail.visit;
            if (!modalMode.value || !form.isDirty || form.processing || visit.method !== 'get' || visit.prefetch) return;
            if (allowNextVisit) {
                allowNextVisit = false;
                return;
            }

            confirmLeave().then(confirmed => {
                if (!confirmed) return;
                allowNextVisit = true;
                // The same visit again with its callbacks, such as closing a workspace tab once the next page loaded.
                const { id, url, completed, cancelled, interrupted, ...options } = visit;
                router.visit(url, options);
            });

            return false;
        });
        window.addEventListener('beforeunload', warnBeforeUnload);
        stopHistory = setUnsavedHistoryGuard(() => modalMode.value && form.isDirty && !form.processing
            ? { historyState: guardedState, url: guardedUrl }
            : null);
    });

    onBeforeUnmount(() => {
        stopBefore?.();
        stopHistory?.();
        window.removeEventListener('beforeunload', warnBeforeUnload);
    });
}
