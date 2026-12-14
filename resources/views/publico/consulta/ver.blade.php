<x-layouts.publico titulo="Minha consulta">
    <x-publico.passo titulo="Minha consulta" />

    @if (session('status'))
        <div class="mb-5 rounded-2xl bg-green-50 p-4 text-lg text-green-950" role="status">{{ session('status') }}</div>
    @endif

    @if ($agendamento->status === \App\Enums\StatusAgendamento::Cancelado)
        <div class="mb-6 rounded-2xl border border-gray-300 bg-white p-5 text-lg">
            <p class="font-semibold">Esta consulta foi cancelada.</p>
            <a href="{{ route('agendar.inicio') }}" class="mt-3 inline-block font-semibold text-primaria-escura underline">Agendar nova consulta</a>
        </div>
    @else
        <x-publico.resumo :local="$agendamento->local" :tipo="$agendamento->tipoConsulta" :inicio="$agendamento->inicio" />

        <dl class="mb-6 space-y-1 text-lg">
            <div><dt class="inline text-texto/80">Paciente:</dt> <dd class="inline font-semibold">{{ $agendamento->paciente->nomeParcial() }}</dd></div>
            <div><dt class="inline text-texto/80">Situação:</dt> <dd class="inline font-semibold">{{ $agendamento->status->rotulo() }}</dd></div>
        </dl>

        @if ($agendamento->local->instrucoes)
            <p class="mb-6 text-lg">{{ $agendamento->local->instrucoes }}</p>
        @endif
        @if ($agendamento->local->link_mapa)
            <a href="{{ $agendamento->local->link_mapa }}" rel="noopener noreferrer" target="_blank" class="mb-6 inline-block text-lg font-semibold text-primaria-escura underline">Ver no mapa</a>
        @endif

        <div class="space-y-3">
            @if ($podeAlterar)
                <a href="{{ route('consulta.remarcar', $token) }}" class="inline-flex min-h-14 w-full items-center justify-center rounded-2xl bg-primaria px-6 text-xl font-semibold text-sobre-primaria">Remarcar</a>
                <a href="{{ route('consulta.cancelar', $token) }}" class="inline-flex min-h-14 w-full items-center justify-center rounded-2xl border-2 border-red-700 bg-white px-6 text-xl font-semibold text-red-800">Cancelar consulta</a>
            @else
                <div class="rounded-2xl border border-destaque bg-white p-4 text-lg">
                    O prazo para cancelar ou remarcar pela internet já passou.
                    @if ($tenant->configuracao('whatsapp_contato'))
                        Fale com o consultório pelo WhatsApp: <strong>{{ $tenant->configuracao('whatsapp_contato') }}</strong>.
                    @else
                        Fale com o consultório.
                    @endif
                </div>
            @endif
            <a href="{{ route('consulta.calendario', $token) }}" class="inline-flex min-h-14 w-full items-center justify-center rounded-2xl border-2 border-destaque bg-white px-6 text-lg font-semibold">Adicionar ao calendário</a>
        </div>

        @if ($recebeWhatsapp)
            <form method="POST" action="{{ route('consulta.whatsapp.parar', $token) }}" class="mt-8 border-t border-destaque pt-5"
                  onsubmit="return confirm('Parar de receber confirmações e lembretes pelo WhatsApp?')">
                @csrf
                <p class="mb-2 text-texto/80">Você recebe confirmação e lembrete pelo WhatsApp.</p>
                <button class="min-h-12 text-lg font-semibold text-primaria-escura underline">Não quero mais receber mensagens</button>
            </form>
        @endif
    @endif
</x-layouts.publico>
