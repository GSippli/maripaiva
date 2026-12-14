import Alpine from 'alpinejs';
import formAgendamento from './painel/form-agendamento';

window.Alpine = Alpine;
Alpine.data('formAgendamento', formAgendamento);
Alpine.start();

// Aplicativo instalável (PWA): o service worker só guarda arquivos estáticos.
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
