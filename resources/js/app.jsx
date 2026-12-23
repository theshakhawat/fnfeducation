import { createInertiaApp, router } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

/** Website name and title separator from General Settings: first from the page's meta tags, then from each visit. */
const metaContent = (name, fallback) => document.querySelector(`meta[name="${name}"]`)?.content || fallback;
const branding = {
    name: metaContent('application-name', import.meta.env.VITE_APP_NAME || 'FNF Education'),
    separator: metaContent('title-separator', '|'),
};

router.on('navigate', (event) => {
    const general = event.detail.page.props.site?.general;
    if (general) {
        branding.name = general.site_name || branding.name;
        branding.separator = general.title_separator || branding.separator;
    }
});

createInertiaApp({
    title: (title) => (title ? `${title} ${branding.separator} ${branding.name}` : branding.name),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.jsx', { eager: true });
        const page = pages[`./Pages/${name}.jsx`];

        if (!page) {
            throw new Error(`Page not found: ${name}`);
        }

        return page;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#10b981',
    },
});
