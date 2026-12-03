import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import mediaPicker from './media-picker';
import richEditor from './rich-editor';

Alpine.plugin(collapse);
Alpine.plugin(focus);
Alpine.data('mediaPicker', mediaPicker);
Alpine.data('richEditor', richEditor);

window.Alpine = Alpine;

Alpine.start();
