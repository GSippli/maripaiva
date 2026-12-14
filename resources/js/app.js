import Alpine from 'alpinejs';
import formAgendamento from './painel/form-agendamento';

window.Alpine = Alpine;
Alpine.data('formAgendamento', formAgendamento);
Alpine.start();
