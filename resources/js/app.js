import './bootstrap';
import Alpine from 'alpinejs';
import './leaflet-init';
import 'leaflet.markercluster';
import 'leaflet.markercluster/dist/MarkerCluster.css';
import 'leaflet.markercluster/dist/MarkerCluster.Default.css';
import Chart from 'chart.js/auto';
import { initMotion } from './motion';
import { initI18n } from './i18n';

window.Alpine = Alpine;

Chart.defaults.font.family = '"Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif';
Chart.defaults.font.size = 13;
Chart.defaults.color = '#6B7280';
Chart.defaults.borderColor = '#E5E7EB';
Chart.defaults.plugins.legend.labels.usePointStyle = true;
window.Chart = Chart;

Alpine.start();

const boot = () => {
    initMotion();
    initI18n();
    window.dispatchEvent(new CustomEvent('sofra:ready'));
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
