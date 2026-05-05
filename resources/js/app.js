import './bootstrap';

import Alpine from 'alpinejs';
import { createApp } from 'vue';

window.Alpine = Alpine;

Alpine.start();

const root = document.getElementById('app');

if (root) {
    createApp({}).mount(root);
}
