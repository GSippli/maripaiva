<x-layouts.painel titulo="Regras e textos">
    <x-painel.cabecalho titulo="Regras e textos" :voltar="route('painel.configuracoes.index')" />

    <form method="POST" action="{{ route('painel.configuracoes.regras.update') }}" class="max-w-2xl space-y-6">
        @csrf @method('PUT')

        <fieldset class="space-y-4 rounded-2xl border border-destaque/60 bg-white p-6">
            <legend class="px-1 font-titulo text-lg font-semibold">Agendamento pela internet</legend>
            <x-form.campo nome="antecedencia_minima_horas" rotulo="Antecedência mínima (horas)" tipo="number" min="0" max="720"
                          :valor="$valores['antecedencia_minima_horas']" ajuda="O paciente não consegue marcar com menos tempo que isso." />
            <x-form.campo nome="dias_maximos_futuro" rotulo="Pode marcar até quantos dias à frente" tipo="number" min="1" max="365"
                          :valor="$valores['dias_maximos_futuro']" />
            <x-form.campo nome="cancelamento_limite_horas" rotulo="Cancelar ou remarcar pelo link até (horas antes)" tipo="number" min="0" max="720"
                          :valor="$valores['cancelamento_limite_horas']" ajuda="Depois desse prazo, o paciente precisa falar com a secretária." />
            <div class="space-y-1">
                <label for="campo-intervalo" class="block font-medium">Horários oferecidos a cada</label>
                <select id="campo-intervalo" name="intervalo_horarios_minutos" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                    @foreach ([10, 15, 20, 30, 45, 60] as $minutos)
                        <option value="{{ $minutos }}" @selected((int) old('intervalo_horarios_minutos', $valores['intervalo_horarios_minutos']) === $minutos)>{{ $minutos }} minutos</option>
                    @endforeach
                </select>
            </div>
        </fieldset>

        <fieldset class="space-y-4 rounded-2xl border border-destaque/60 bg-white p-6">
            <legend class="px-1 font-titulo text-lg font-semibold">Textos da página</legend>
            <x-form.campo nome="texto_boas_vindas" rotulo="Mensagem de boas-vindas" :valor="$valores['texto_boas_vindas']" />
            <x-form.campo nome="texto_rodape" rotulo="Texto do rodapé (opcional)" :valor="$valores['texto_rodape']" />
        </fieldset>

        <fieldset class="space-y-4 rounded-2xl border border-destaque/60 bg-white p-6">
            <legend class="px-1 font-titulo text-lg font-semibold">Contato exibido ao paciente</legend>
            <x-form.campo nome="telefone_contato" rotulo="Telefone" :valor="$valores['telefone_contato']" />
            <x-form.campo nome="whatsapp_contato" rotulo="WhatsApp da secretária" :valor="$valores['whatsapp_contato']" ajuda="Para dúvidas ou quando não houver horário disponível." />
            <x-form.campo nome="email_contato" rotulo="E-mail" tipo="email" :valor="$valores['email_contato']" />
        </fieldset>

        <x-form.botao>Salvar</x-form.botao>
    </form>
</x-layouts.painel>
