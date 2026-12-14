import './bootstrap';

import Alpine from 'alpinejs';
import { escapeHtml, getCsrfToken, showFeedback } from './lib/dom';
import { apiFetch } from './lib/api';
import { notificationsBell } from './components/notifications-bell';

window.OmulPotrivit = {
    escapeHtml,
    getCsrfToken,
    showFeedback,
    apiFetch,
};

window.notificationsBell = notificationsBell;
window.Alpine = Alpine;

Alpine.start();
