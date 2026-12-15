@php use App\Support\DataLocal; @endphp
<x-layouts.painel titulo="Plantões e compromissos">
    <x-painel.cabecalho titulo="Plantões e compromissos">
        <x-painel.link-botao variante="secundario" :href="route('painel.agenda-pessoal.calendario')">Agenda no celular</x-painel.link-botao>
        <x-painel.link-botao :href="route('painel.agenda-pessoal.create')">+ Plantão ou compromisso</x-painel.link-botao>
    </x-painel.cabecalho>

    <div class="mb-4 flex items-center gap-2">
        <a href="{{ route('painel.agenda-pessoal.index', ['mes' => $anterior]) }}" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-gray-300 bg-white" aria-label="Mês anterior">&larr;</a>
        <h2 class="min-w-48 text-center font-titulo text-xl font-semibold">{{ ucfirst($mes->locale('pt_BR')->translatedFormat('F \d\e Y')) }}</h2>
        <a href="{{ route('painel.agenda-pessoal.index', ['mes' => $proximo]) }}" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-gray-300 bg-white" aria-label="Próximo mês">&rarr;</a>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ([['Plantões no mês', $resumo['plantoes']], ['Horas de plantão', str_replace('.', ',', $resumo['horas']).'h'], ['Repassados a colegas', $resumo['repassados']], ['Cobrindo colegas', $resumo['cobrindo']]] as [$rotulo, $valor])
            <div class="rounded-2xl border border-destaque/60 bg-white p-4">
                <dt class="text-sm text-texto/80">{{ $rotulo }}</dt>
                <dd class="text-2xl font-bold tabular-nums">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
        <section>
            <h2 class="mb-3 font-titulo text-lg font-semibold">No mês</h2>
            <ul class="space-y-2">
                @forelse ($compromissos as $c)
                    @php $ini = DataLocal::local($c->inicio); $fim = DataLocal::local($c->fim); @endphp
                    <li>
                        <a href="{{ route('painel.agenda-pessoal.show', $c) }}" @class(['flex flex-wrap items-center gap-x-4 gap-y-1 rounded-2xl border border-destaque/60 p-4 hover:ring-2 hover:ring-primaria/30', 'bg-suave' => ! $c->repassado(), 'bg-white' => $c->repassado()])>
                            <span class="min-w-28 font-semibold tabular-nums">{{ ucfirst($ini->locale('pt_BR')->translatedFormat('D d/m')) }}</span>
                            <span class="tabular-nums">{{ $ini->format('H:i') }}–{{ $fim->format('H:i') }}</span>
                            <span class="font-medium @if($c->repassado()) line-through @endif">{{ $c->titulo }}</span>
                            <span class="text-sm text-texto/80">{{ $c->tipo->rotulo() }}@if ($c->serie_id) · repete @endif</span>
                            @if ($c->repassado())<span class="rounded-full bg-white px-2 py-0.5 text-sm font-medium ring-1 ring-destaque">Repassado: {{ $c->repassado_para }}</span>@endif
                            @if ($c->cobrindo_colega)<span class="rounded-full bg-white px-2 py-0.5 text-sm font-medium ring-1 ring-destaque">Cobrindo: {{ $c->cobrindo_colega }}</span>@endif
                        </a>
                    </li>
                @empty
                    <li class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-center text-texto/80">Nada neste mês.</li>
                @endforelse
            </ul>
        </section>

        <section>
            <h2 class="mb-3 font-titulo text-lg font-semibold">Repetições ativas</h2>
            <ul class="space-y-2">
                @forelse ($series as $s)
                    <li class="rounded-2xl border border-destaque/60 bg-white p-4">
                        <p class="font-semibold">{{ $s->titulo }}</p>
                        <p class="text-sm text-texto/80">{{ $s->descricaoRepeticao() }} · {{ substr($s->hora_inicio, 0, 5) }}, {{ intdiv($s->duracao_minutos, 60) }}h{{ $s->duracao_minutos % 60 ? sprintf('%02d', $s->duracao_minutos % 60) : '' }}</p>
                        <a class="mt-1 inline-block text-sm font-semibold underline" href="{{ route('painel.agenda-pessoal.serie.edit', $s) }}">Editar repetição</a>
                    </li>
                @empty
                    <li class="text-texto/80">Nenhuma. Ao criar um plantão, marque “Repete toda semana”.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.painel>
