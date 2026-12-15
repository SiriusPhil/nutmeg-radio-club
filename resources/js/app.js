import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import netLogger from './net-logger';

window.Alpine = Alpine;
Alpine.plugin(focus);
Alpine.data('netLogger', netLogger);

// Heavier pieces load only on the pages that use them.
const modules = {
    richEditor: () => import('./editor'),
    eventCalendar: () => import('./calendar'),
    homeDashboard: () => import('./dashboard'),
};

const needed = Object.keys(modules).filter((name) => document.querySelector(`[x-data^="${name}"]`));
Promise.all(needed.map(async (name) => Alpine.data(name, (await modules[name]()).default))).then(() => Alpine.start());
