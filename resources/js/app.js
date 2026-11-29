import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { installUnsavedHistoryGuard } from './lib/unsavedHistoryGuard';

installUnsavedHistoryGuard();

createInertiaApp({
    resolve: (name) => resolvePageComponent(
        `./pages/${name}.vue`,
        import.meta.glob('./pages/**/*.vue'),
    ),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);

        const loadingScreen = document.getElementById('app-loading-screen');
        if (loadingScreen) {
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    loadingScreen.classList.add('is-hidden');
                    window.setTimeout(() => loadingScreen.remove(), 250);
                });
            });
        }
    },
});
