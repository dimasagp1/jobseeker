import './bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { syncCsrfMeta } from '@/utils/csrfRequest';
import { syncListFilterMemory } from '@/composables/useListFilterMemory';

const appName = document.getElementsByTagName('title')[0]?.innerText || 'HerbaTech Job Portal';

router.on('navigate', (event) => {
    const token = event?.detail?.page?.props?.csrfToken;
    if (token) syncCsrfMeta(token);
    syncListFilterMemory(event?.detail?.page?.url);
});

router.on('success', (event) => {
    const token = event?.detail?.page?.props?.csrfToken;
    if (token) syncCsrfMeta(token);
    syncListFilterMemory(event?.detail?.page?.url);
});

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        const page = pages[`./Pages/${name}.vue`];
        if (!page) {
            throw new Error(`Inertia page not found: ./Pages/${name}.vue`);
        }
        return page;
    },
    setup({ el, App, props, plugin }) {
        const initialToken = props?.initialPage?.props?.csrfToken;
        if (initialToken) syncCsrfMeta(initialToken);
        syncListFilterMemory(props?.initialPage?.url);

        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: 'rgb(var(--brand-rgb))',
        showSpinner: false,
    },
});
