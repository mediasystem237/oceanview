import Alpine from 'alpinejs';
import richTextEditor from './rich-text-editor';
import dateRangePicker from './date-range-picker';
import availabilityGrid from './availability-grid';
import registerUiActions from './ui-actions';
import notificationBell from './notification-bell';
import sortableList from './sortable-list';
import pushToggle from './push-toggle';
import registerPhotoResize from './photo-resize';

// Extranet only: TipTap (rich text) and the availability grid stay out of the public bundle.
registerUiActions();
registerPhotoResize();

window.Alpine = Alpine;
Alpine.data('richTextEditor', richTextEditor);
Alpine.data('dateRangePicker', dateRangePicker);
Alpine.data('availabilityGrid', availabilityGrid);
Alpine.data('notificationBell', notificationBell);
Alpine.data('sortableList', sortableList);
Alpine.data('pushToggle', pushToggle);

Alpine.start();
