import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import netLogger from './net-logger';

window.Alpine = Alpine;
Alpine.plugin(focus);
Alpine.data('netLogger', netLogger);
Alpine.start();
