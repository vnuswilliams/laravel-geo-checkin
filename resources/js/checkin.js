import * as L from 'leaflet';
import '../css/checkin.css';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

// En build bundlé, Leaflet ne retrouve plus automatiquement ses icônes de
// marqueurs : on les fournit explicitement depuis les modules npm installés.
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

// Expose Leaflet sur window pour les vues du package (initialisation Alpine).
window.L = window.L || L;
