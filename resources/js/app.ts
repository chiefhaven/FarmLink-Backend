import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import axios, { type AxiosError } from 'axios';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, Fragment, h } from 'vue';
import ToastHost from './components/ToastHost.vue';
import { initializeTheme } from './composables/useAppearance';
import { addErrorToast } from './lib/toasts';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

axios.interceptors.response.use(
    (response) => response,
    (
        error: AxiosError<{
            message?: string;
            errors?: Record<string, unknown>;
        }>,
    ) => {
        const responseData = error.response?.data;
        const validationMessages = responseData?.errors
            ? Object.values(responseData.errors)
                  .flatMap((messages) =>
                      Array.isArray(messages) ? messages : [messages],
                  )
                  .filter(
                      (message): message is string =>
                          typeof message === 'string',
                  )
            : [];
        const message =
            validationMessages[0] ||
            responseData?.message ||
            (error.response
                ? `The server returned an error (${error.response.status}). Please try again.`
                : 'Unable to reach the server. Please check your connection and try again.');

        addErrorToast(message);
        return Promise.reject(error);
    },
);

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        createApp({
            render: () => h(Fragment, [h(App, props), h(ToastHost)]),
        })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();
