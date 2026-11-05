import Alpine from 'alpinejs';
import richTextEditor from './rich-text-editor';
import dateRangePicker from './date-range-picker';
import availabilityGrid from './availability-grid';
import registerUiActions from './ui-actions';
import notificationBell from './notification-bell';

registerUiActions();

window.Alpine = Alpine;
Alpine.data('richTextEditor', richTextEditor);
Alpine.data('dateRangePicker', dateRangePicker);
Alpine.data('availabilityGrid', availabilityGrid);
Alpine.data('notificationBell', notificationBell);

Alpine.start();
