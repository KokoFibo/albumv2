import '../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import AppLayout from './Layouts/AppLayout.vue';
import AdminLayout from './Layouts/AdminLayout.vue';
import AuthLayout from './Layouts/AuthLayout.vue';

const pages = import.meta.glob('./Pages/**/*.vue');

createInertiaApp({
    title: (t) => (t ? `${t} · Album` : 'Album'),
    resolve: async (name) => {
        const page = (await pages[`./Pages/${name}.vue`]()).default;
        if (page.layout === undefined) {
            page.layout = name.startsWith('Auth/') ? AuthLayout : name.startsWith('Admin/') ? AdminLayout : name === 'Guest' ? null : AppLayout;
        }
        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el);
    },
    progress: { color: '#4f46e5', showSpinner: false },
});
