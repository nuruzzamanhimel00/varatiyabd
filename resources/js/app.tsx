import { createInertiaApp } from '@inertiajs/react';
import { initRouterAccessibility } from '@/lib/a11y';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

initRouterAccessibility();

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: '#4B5563',
    },
});
