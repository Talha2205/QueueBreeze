import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { route as routeFn } from 'ziggy-js';
import { initializeTheme } from './hooks/use-appearance';
import { initializeLocale, useLocale } from './lib/locale';

declare global {
    const route: typeof routeFn;
}

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.tsx`, import.meta.glob('./pages/**/*.tsx')),
    setup({ el, App, props }) {
        const root = createRoot(el);

        // Reading the locale here re-renders the page, forms intact, when the language is switched.
        const Root = () => {
            useLocale();

            return <App {...props} />;
        };

        root.render(<Root />);
    },
    progress: {
        color: '#0f766e',
    },
});

// This will set light / dark mode on load...
initializeTheme();
initializeLocale();
