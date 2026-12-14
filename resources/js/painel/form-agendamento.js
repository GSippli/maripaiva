// Formulário de agendamento do painel: busca pacientes pelo telefone e sugere horários livres.
export default function formAgendamento(estado) {
    return {
        ...estado,

        iniciar() {
            this.buscarHorarios();
            if (this.telefone && !this.pacientes.length) {
                this.buscarPacientes();
            }
        },

        async buscar(url, params) {
            const resposta = await fetch(url + '?' + new URLSearchParams(params), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            return resposta.ok ? resposta.json() : null;
        },

        async buscarPacientes() {
            const digitos = (this.telefone || '').replace(/\D/g, '');
            if (digitos.length < 10) {
                this.pacientes = [];
                this.pacienteId = '';
                return;
            }
            const dados = await this.buscar(this.urlPacientes, { telefone: this.telefone });
            this.pacientes = dados?.pacientes ?? [];
            if (!this.pacientes.some((p) => String(p.id) === String(this.pacienteId))) {
                this.pacienteId = '';
            }
        },

        async buscarHorarios() {
            if (!this.tipo || !this.local || !this.data) {
                this.horarios = [];
                return;
            }
            this.carregandoHorarios = true;
            const params = { tipo: this.tipo, local: this.local, data: this.data };
            if (this.ignorar) params.ignorar = this.ignorar;
            const dados = await this.buscar(this.urlHorarios, params);
            this.horarios = dados?.horarios ?? [];
            this.carregandoHorarios = false;
        },
    };
}
