import Alpine from 'alpinejs';
import './geography';
import './field-drafts';
import './map/map';
import './charts';
import './public';

if (!window.Alpine) {
    window.Alpine = Alpine;
    Alpine.start();
}
