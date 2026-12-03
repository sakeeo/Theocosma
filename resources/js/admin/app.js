import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import mediaPicker from './media-picker';
import richEditor from './rich-editor';
import pageEditor from './page-editor';
import menuBuilder from './menu-builder';

Alpine.plugin(collapse);
Alpine.plugin(focus);
Alpine.data('mediaPicker', mediaPicker);
Alpine.data('richEditor', richEditor);
Alpine.data('pageEditor', pageEditor);
Alpine.data('menuBuilder', menuBuilder);

window.Alpine = Alpine;

Alpine.start();
