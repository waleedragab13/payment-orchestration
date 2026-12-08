import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ConfigProvider } from 'reka-ui';
import ThemeProvider from './components/layout/ThemeProvider.vue';
import './bootstrap';
import '../css/app.css';

createInertiaApp({
    title: (title) => `${title} · Engaz Payment`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        createApp({
            setup() {
                return () => h(
                    ConfigProvider,
                    { dir: props.initialPage.props.direction ?? 'ltr' },
                    {
                        default: () => h(ThemeProvider, {}, {
                            default: () => h(App, props),
                        }),
                    },
                );
            },
        }).use(plugin).mount(el);
    },
    progress: { color: '#465fff' },
});
