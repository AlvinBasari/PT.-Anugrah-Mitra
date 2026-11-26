import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { Html5Qrcode } from 'html5-qrcode';

Object.assign(window, {
    Alpine,
    Chart,
    Html5Qrcode,
});

const bootAlpine = () => {
    if (!window.__alpineBooted) {
        window.__alpineBooted = true;
        window.Alpine.start();
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootAlpine);
} else {
    bootAlpine();
}
