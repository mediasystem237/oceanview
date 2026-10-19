import Alpine from 'alpinejs';
import richTextEditor from './rich-text-editor';
import dateRangePicker from './date-range-picker';

window.Alpine = Alpine;
Alpine.data('richTextEditor', richTextEditor);
Alpine.data('dateRangePicker', dateRangePicker);

Alpine.start();
