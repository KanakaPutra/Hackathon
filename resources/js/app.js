import L from 'leaflet';

window.L = L;
window.dispatchEvent(new CustomEvent('leaflet:ready'));
