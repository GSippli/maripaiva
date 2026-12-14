<x-layouts.painel titulo="Bloqueios">
    <x-painel.cabecalho titulo="Bloqueios (férias, feriados)" :voltar="route('painel.configuracoes.index')" />

    <div class="grid gap-6 lg:grid-cols-[1fr_1fr]">
        <form method="POST" action="{{ route('painel.configuracoes.bloqueios.store') }}"
              class="space-y-4 rounded-2xl border border-destaque/60 bg-white p-6">
            @csrf
            <h2 class="font-titulo text-lg font-semibold">Novo bloqueio</h2>
            <p class="text-sm text-texto/80">Sem horário, o bloqueio vale para o dia inteiro. Consultas já marcadas não são canceladas automaticamente.</p>

            <div class="grid grid-cols-2 gap-3">
                <x-form.campo nome="data_inicio" rotulo="De (data)" tipo="date" required />
                <x-form.campo nome="hora_inicio" rotulo="Hora (opcional)" tipo="time" />
                <x-form.campo nome="data_fim" rotulo="Até (data)" tipo="date" required />
                <x-form.campo nome="hora_fim" rotulo="Hora (opcional)" tipo="time" />
            </div>

            <div class="space-y-1">
                <label for="campo-local_id" class="block font-medium">Local</label>
                <select id="campo-local_id" name="local_id" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                    <option value="">Todos os locais</option>
                    @foreach ($locais as $local)
                        <option value="{{ $local->id }}" @selected(old('local_id') == $local->id)>{{ $local->nome }}</option>
                    @endforeach
                </select>
                @error('local_id')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
            </div>

            <x-form.campo nome="motivo" rotulo="Motivo (opcional)" ajuda="Ex.: Férias, Feriado, Congresso" />
            <x-form.botao>Criar bloqueio</x-form.botao>
        </form>

        <section>
            <h2 class="mb-3 font-titulo text-lg font-semibold">Bloqueios atuais e futuros</h2>
            @forelse ($bloqueios as $bloqueio)
                @php($ini = \App\Support\DataLocal::local($bloqueio->inicio))
                @php($fim = \App\Support\DataLocal::local($bloqueio->fim))
                <div class="mb-3 flex items-start justify-between gap-3 rounded-2xl border border-destaque/60 bg-white p-4">
                    <div>
                        <p class="font-semibold">{{ $bloqueio->motivo ?: 'Bloqueio' }}</p>
                        <p>{{ $ini->format('d/m/Y H:i') }} até {{ $fim->format('d/m/Y H:i') }}</p>
                        <p class="text-sm text-texto/75">{{ $bloqueio->local?->nome ?? 'Todos os locais' }}</p>
                    </div>
                    <form method="POST" action="{{ route('painel.configuracoes.bloqueios.destroy', $bloqueio) }}"
                          onsubmit="return confirm('Remover este bloqueio? Os horários voltarão a ficar disponíveis.')">
                        @csrf @method('DELETE')
                        <button class="min-h-11 rounded-lg border border-gray-300 px-3 text-red-700 hover:bg-red-50">Remover</button>
                    </form>
                </div>
            @empty
                <p class="rounded-2xl border border-dashed border-gray-300 p-6 text-center">Nenhum bloqueio.</p>
            @endforelse
        </section>
    </div>
</x-layouts.painel>
