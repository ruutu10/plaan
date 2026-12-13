import { createInertiaApp } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';
import { i18n } from '@/lib/i18n';
import { attachSentryToVueApp, initializeSentry } from '@/lib/sentry';

const appName = import.meta.env.VITE_APP_NAME || 'Plaan';

// This must run before the app boots so early errors are captured...
initializeSentry();

createInertiaApp({
    withApp: (app) => {
        app.use(i18n);
        attachSentryToVueApp(app);
    },
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            // Pages that bring their own (public) layout with them.
            case name === 'Welcome':
            case name === 'TechnicalPlan':
            case name === 'Manual':
            case name === 'recordings/Download':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
            case name.startsWith('teams/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();
