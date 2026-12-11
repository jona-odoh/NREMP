import Alpine from 'alpinejs';
import './geography';
import './field-drafts';
import './map/map';

if (!window.Alpine) {
    window.Alpine = Alpine;
    Alpine.start();
}
