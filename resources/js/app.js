import './bootstrap';

import Alpine from 'alpinejs';
import './language-switch';
import './student-proof';
import { syncThemeControls } from './theme';

window.Alpine = Alpine;

Alpine.start();
syncThemeControls();

document.addEventListener('DOMContentLoaded', function () {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});
