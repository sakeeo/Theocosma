import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import mediaPicker from './media-picker';

Alpine.plugin(collapse);
Alpine.plugin(focus);
Alpine.data('mediaPicker', mediaPicker);

window.Alpine = Alpine;

Alpine.start();
