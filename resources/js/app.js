import Alpine from 'alpinejs';
import dateRangePicker from './date-range-picker';
import registerUiActions from './ui-actions';
import photoViewer from './photo-viewer';

// Public site and sign-in pages. The extranet has its own, heavier bundle (admin.js).
registerUiActions();

window.Alpine = Alpine;
Alpine.data('dateRangePicker', dateRangePicker);
Alpine.data('photoViewer', photoViewer);

Alpine.start();
