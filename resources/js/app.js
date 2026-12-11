import './bootstrap';

import Alpine from 'alpinejs';
import { escapeHtml, getCsrfToken, showFeedback } from './lib/dom';
import { apiFetch } from './lib/api';

window.OmulPotrivit = {
    escapeHtml,
    getCsrfToken,
    showFeedback,
    apiFetch,
};

window.Alpine = Alpine;

Alpine.start();
