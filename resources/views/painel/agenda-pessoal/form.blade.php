@php
    use App\Enums\TipoCompromisso;
    $editandoOcorrencia = $compromisso->exists;
    $criando = ! $editandoOcorrencia && ! $serie;
    $acao = $serie ? route('painel.agenda-pessoal.serie.update', $serie) : ($editandoOcorrencia ? route('painel.agenda-pessoal.update', $compromisso) : route('painel.agenda-pessoal.store'));
    $titulo = $serie ? 'Editar repetição' : ($editandoOcorrencia ? 'Editar' : 'Novo plantão ou compromisso');
    $diasNomes = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];
    $diasMarcados = array_map('intval', old('dias_semana', $valores['dias_semana'] ?? []));
    $tipoAtual = old('tipo', $compromisso->tipo?->value ?? 'plantao');
@endphp
<x-layouts.painel :titulo="$titulo">
    <x-painel.cabecalho :titulo="$titulo" :voltar="$editandoOcorrencia ? route('painel.agenda-pessoal.show', $compromisso) : route('painel.agenda-pessoal.index')" />

    <form method="POST" action="{{ $acao }}" class="max-w-2xl space-y-6"
          x-data="{ repetir: @js((bool) old('repetir', (bool) $serie)), tipo: @js($tipoAtual), ini: @js(old('hora_inicio', $valores['hora_inicio'])), fim: @js(old('hora_fim', $valores['hora_fim'])),
                    get duracao() { if (!this.ini || !this.fim) return ''; const [a,b] = this.ini.split(':').map(Number), [c,d] = this.fim.split(':').map(Number);
                      let m = (c*60+d) - (a*60+b); const vira = m <= 0; if (vira) m += 1440; const h = Math.floor(m/60), r = m%60;
                      return (h ? h + 'h' : '') + (r ? String(r).padStart(2,'0') + 'min' : '') + (vira ? ', termina no dia seguinte' : ''); } }">
        @csrf
        @if ($editandoOcorrencia || $serie) @method('PUT') @endif

        @if ($editandoOcorrencia && $compromisso->serie_id)
            <p class="rounded-xl bg-suave p-3">Esta alteração vale só para este dia. Para mudar todos os dias,
                <a class="font-semibold underline" href="{{ route('painel.agenda-pessoal.serie.edit', $compromisso->serie_id) }}">edite a repetição</a>.</p>
        @endif
        @if ($serie)
            <p class="rounded-xl bg-suave p-3">As mudanças valem de hoje em diante. Dias que você já alterou ou repassou um a um ficam como estão.</p>
        @endif

        <fieldset class="space-y-3 rounded-2xl border border-destaque/60 bg-white p-5">
            <legend class="px-1 font-titulo text-lg font-semibold">O que é</legend>
            <div class="grid gap-2 sm:grid-cols-3">
                @foreach (TipoCompromisso::cases() as $t)
                    <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border border-gray-300 px-4 has-[:checked]:border-primaria has-[:checked]:bg-suave">
                        <input type="radio" name="tipo" value="{{ $t->value }}" x-model="tipo" @checked($tipoAtual === $t->value) class="h-5 w-5 accent-[var(--marca-primaria)]">
                        <span class="font-medium">{{ $t->rotulo() }}</span>
                    </label>
                @endforeach
            </div>
            @error('tipo')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror

            <x-form.campo nome="lugar" rotulo="Onde" :valor="$compromisso->lugar" maxlength="160" ajuda="Ex.: Hospital Icaraí — Emergência" />
            <x-form.campo nome="titulo" rotulo="Descrição (opcional)" :valor="$compromisso->exists || $serie ? $compromisso->titulo : null" maxlength="120" ajuda="Se ficar em branco, usamos o local ou o tipo." />
            <div x-show="tipo === 'plantao'">
                <x-form.campo nome="cobrindo_colega" rotulo="Cobrindo plantão de um colega? (opcional)" :valor="$compromisso->cobrindo_colega" maxlength="120" ajuda="Nome do colega, para lembrar quem você está cobrindo." />
            </div>
        </fieldset>

        <fieldset class="space-y-3 rounded-2xl border border-destaque/60 bg-white p-5">
            <legend class="px-1 font-titulo text-lg font-semibold">Quando</legend>
            @unless ($serie)
                <x-form.campo nome="data" rotulo="Data" tipo="date" :valor="$valores['data']" required :ajuda="$criando ? 'Se repetir, vale a partir desta data.' : null" />
            @endunless
            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label for="campo-hora_inicio" class="block font-medium">Começa às</label>
                    <input id="campo-hora_inicio" type="time" name="hora_inicio" x-model="ini" required class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                    @error('hora_inicio')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-1">
                    <label for="campo-hora_fim" class="block font-medium">Termina às</label>
                    <input id="campo-hora_fim" type="time" name="hora_fim" x-model="fim" required class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                    @error('hora_fim')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>
            </div>
            <p class="text-sm text-texto/80" aria-live="polite">Duração: <strong x-text="duracao"></strong></p>
            <p class="text-sm text-texto/75">Plantão noturno ou de 24h: coloque a hora de término menor ou igual à de início; o sistema entende que termina no dia seguinte.</p>

            @if ($criando)
                <x-form.caixa nome="repetir" rotulo="Repete toda semana" :marcado="(bool) old('repetir')" x-model="repetir" ajuda="Ex.: plantão todo sábado. Os próximos meses já aparecem na agenda." />
            @endif

            @if ($criando || $serie)
                <div x-show="repetir" class="space-y-3 rounded-xl bg-suave/60 p-4">
                    <p class="font-medium">Em quais dias</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($diasNomes as $n => $nome)
                            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 has-[:checked]:border-primaria">
                                <input type="checkbox" name="dias_semana[]" value="{{ $n }}" @checked(in_array($n, $diasMarcados, true)) class="h-5 w-5 accent-[var(--marca-primaria)]"> {{ $nome }}
                            </label>
                        @endforeach
                    </div>
                    @error('dias_semana')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1">
                            <label for="campo-intervalo" class="block font-medium">Frequência</label>
                            <select id="campo-intervalo" name="intervalo_semanas" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                                @foreach ([1 => 'Toda semana', 2 => 'A cada 2 semanas', 3 => 'A cada 3 semanas', 4 => 'A cada 4 semanas'] as $n => $rotulo)
                                    <option value="{{ $n }}" @selected((int) old('intervalo_semanas', $valores['intervalo_semanas'] ?? 1) === $n)>{{ $rotulo }}</option>
                                @endforeach
                            </select>
                        </div>
                        <x-form.campo nome="data_fim" rotulo="Até (opcional)" tipo="date" :valor="$valores['data_fim'] ?? null" ajuda="Em branco: continua até você encerrar." />
                    </div>
                </div>
            @endif
        </fieldset>

        <fieldset class="space-y-3 rounded-2xl border border-destaque/60 bg-white p-5">
            <legend class="px-1 font-titulo text-lg font-semibold">Agenda de consultas</legend>
            <input type="hidden" name="bloqueia_agenda" value="0">
            <x-form.caixa nome="bloqueia_agenda" rotulo="Bloquear consultas neste horário"
                          :marcado="(bool) old('bloqueia_agenda', $compromisso->bloqueia_agenda ?? true)"
                          ajuda="Pacientes não conseguem marcar nesse período, em nenhum consultório. A secretária vê apenas “indisponível”." />
            <div class="space-y-1">
                <label for="campo-observacao" class="block font-medium">Anotações (opcional)</label>
                <textarea id="campo-observacao" name="observacao" rows="3" maxlength="1000" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">{{ old('observacao', $compromisso->observacao) }}</textarea>
                <p class="text-sm text-texto/75">Só você vê. Não coloque dados de pacientes aqui.</p>
            </div>
        </fieldset>

        <div class="flex flex-wrap gap-3">
            <x-form.botao>Salvar</x-form.botao>
            <x-painel.link-botao variante="secundario" :href="route('painel.agenda-pessoal.index')">Cancelar</x-painel.link-botao>
        </div>
    </form>
</x-layouts.painel>
