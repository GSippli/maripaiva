@php
    $url = fn (array $params) => route('painel.inicio', array_merge(['visao' => $visao, 'data' => $data->format('Y-m-d')], $filtros, $params));
    $diasSemana = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
@endphp
<x-layouts.painel titulo="Agenda">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-titulo text-2xl font-semibold">Agenda</h1>
        <div class="flex flex-wrap gap-2">
            @if ($verPessoal)
                <x-painel.link-botao variante="secundario" :href="route('painel.agenda-pessoal.create', ['data' => $visao === 'dia' ? $data->format('Y-m-d') : $hoje->format('Y-m-d')])">
                    + Plantão ou compromisso
                </x-painel.link-botao>
            @endif
            <x-painel.link-botao :href="route('painel.agendamentos.create', ['data' => $visao === 'dia' ? $data->format('Y-m-d') : $hoje->format('Y-m-d')])">
                + Novo agendamento
            </x-painel.link-botao>
        </div>
    </div>

    {{-- Navegação --}}
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <nav class="inline-flex rounded-xl border border-gray-300 bg-white p-1" aria-label="Visão da agenda">
            @foreach (\App\Http\Controllers\Painel\Agenda\AgendaController::VISOES as $chave => $rotulo)
                <a href="{{ $url(['visao' => $chave]) }}" @if($visao === $chave) aria-current="page" @endif
                   @class(['min-h-10 rounded-lg px-4 py-2 font-medium', 'bg-primaria text-sobre-primaria' => $visao === $chave, 'hover:bg-gray-100' => $visao !== $chave])>{{ $rotulo }}</a>
            @endforeach
        </nav>

        <div class="inline-flex items-center gap-1">
            <a href="{{ $url(['data' => $anterior]) }}" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-gray-50" aria-label="Anterior">&larr;</a>
            <a href="{{ $url(['data' => $hoje->format('Y-m-d')]) }}" class="inline-flex min-h-11 items-center rounded-xl border border-gray-300 bg-white px-4 font-medium hover:bg-gray-50">Hoje</a>
            <a href="{{ $url(['data' => $proximo]) }}" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-gray-50" aria-label="Próximo">&rarr;</a>
        </div>

        <form method="GET" action="{{ route('painel.inicio') }}" class="flex flex-wrap items-center gap-2 md:ml-auto">
            <input type="hidden" name="visao" value="{{ $visao }}">
            <label class="sr-only" for="filtro-data">Ir para a data</label>
            <input id="filtro-data" type="date" name="data" value="{{ $data->format('Y-m-d') }}" class="min-h-11 rounded-xl border border-gray-300 bg-white px-3">
            @if ($locais->count() > 1)
                <label class="sr-only" for="filtro-local">Local</label>
                <select id="filtro-local" name="local" class="min-h-11 rounded-xl border border-gray-300 bg-white px-3">
                    <option value="">Todos os locais</option>
                    @foreach ($locais as $l)
                        <option value="{{ $l->id }}" @selected($localId === $l->id)>{{ $l->nome }}</option>
                    @endforeach
                </select>
            @endif
            <label class="inline-flex min-h-11 items-center gap-2 px-1">
                <input type="checkbox" name="cancelados" value="1" @checked($cancelados) class="h-5 w-5"> Mostrar cancelados
            </label>
            <x-form.botao variante="secundario" class="min-h-11">Aplicar</x-form.botao>
        </form>
    </div>

    <h2 class="mb-4 font-titulo text-xl font-semibold">{{ $titulo }}</h2>

    @if ($visao === 'dia')
        @php $dia = reset($dias); @endphp
        @foreach ($dia['bloqueios'] as $b)
            <div class="mb-3 rounded-xl border border-amber-300 bg-amber-50 p-3 text-amber-950">
                <strong>Bloqueio:</strong> {{ $b->motivo ?: 'agenda fechada' }}
                ({{ \App\Support\DataLocal::local($b->inicio)->format('d/m H:i') }} até {{ \App\Support\DataLocal::local($b->fim)->format('d/m H:i') }}, {{ $b->local?->nome ?? 'todos os locais' }})
            </div>
        @endforeach

        @foreach ($dia['compromissos'] as $c)
            @include('painel.agenda._compromisso', ['c' => $c, 'completo' => true])
        @endforeach

        <div class="space-y-3">
            @forelse ($dia['agendamentos'] as $a)
                @include('painel.agenda._cartao', ['a' => $a])
            @empty
                <p class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-center text-texto/80">Nenhuma consulta neste dia.</p>
            @endforelse
        </div>
        @php $total = $dia['agendamentos']->where('status', '!=', \App\Enums\StatusAgendamento::Cancelado)->count(); @endphp
        @if ($total)
            <p class="mt-4 text-texto/80">{{ $total }} {{ $total === 1 ? 'consulta' : 'consultas' }} no dia.</p>
        @endif

    @elseif ($visao === 'semana')
        <div class="grid gap-3 md:grid-cols-7">
            @foreach ($dias as $chave => $dia)
                @php $ehHoje = $dia['data']->equalTo($hoje); @endphp
                <section @class(['rounded-2xl border bg-white p-3', 'border-primaria ring-2 ring-primaria/30' => $ehHoje, 'border-destaque/60' => ! $ehHoje])>
                    <a href="{{ $url(['visao' => 'dia', 'data' => $chave]) }}" class="mb-2 block font-semibold hover:underline">
                        {{ $diasSemana[$dia['data']->dayOfWeekIso - 1] }} {{ $dia['data']->format('d/m') }}
                    </a>
                    @if ($dia['bloqueios']->isNotEmpty())
                        <p class="mb-2 rounded bg-amber-50 px-2 py-1 text-sm text-amber-950">Bloqueio{{ $dia['bloqueios']->first()->motivo ? ': '.$dia['bloqueios']->first()->motivo : '' }}</p>
                    @endif
                    @foreach ($dia['compromissos'] as $c)
                        @include('painel.agenda._compromisso', ['c' => $c, 'completo' => false])
                    @endforeach
                    <ul class="space-y-1.5">
                        @forelse ($dia['agendamentos'] as $a)
                            <li>
                                <a href="{{ route('painel.agendamentos.show', $a) }}" class="block rounded-lg px-2 py-1.5 text-sm hover:bg-destaque/30">
                                    <span class="font-semibold tabular-nums">{{ \App\Support\DataLocal::local($a->inicio)->format('H:i') }}</span>
                                    <span @class(['line-through' => $a->status === \App\Enums\StatusAgendamento::Cancelado])>{{ $a->paciente->nome }}</span>
                                    <x-painel.status :status="$a->status" class="mt-0.5 !text-xs" />
                                </a>
                            </li>
                        @empty
                            @if ($dia['compromissos']->isEmpty())<li class="text-sm text-texto/70">Livre</li>@endif
                        @endforelse
                    </ul>
                </section>
            @endforeach
        </div>

    @else
        <div class="overflow-hidden rounded-2xl border border-destaque/60 bg-white">
            <div class="grid grid-cols-7 border-b border-destaque/60 bg-destaque/20 text-center text-sm font-semibold">
                @foreach ($diasSemana as $d)<div class="py-2">{{ $d }}</div>@endforeach
            </div>
            <div class="grid grid-cols-7">
                @foreach ($dias as $chave => $dia)
                    @php
                        $foraDoMes = $dia['data']->month !== $data->month;
                        $qtd = $dia['agendamentos']->where('status', '!=', \App\Enums\StatusAgendamento::Cancelado)->count();
                        $ehHoje = $dia['data']->equalTo($hoje);
                    @endphp
                    <a href="{{ $url(['visao' => 'dia', 'data' => $chave]) }}"
                       @class(['min-h-20 border-b border-r border-destaque/40 p-1.5 hover:bg-destaque/20 sm:min-h-24 sm:p-2', 'bg-gray-50 text-texto/70' => $foraDoMes, 'bg-amber-50' => ! $foraDoMes && $dia['bloqueios']->isNotEmpty()])
                       aria-label="{{ $dia['data']->format('d/m') }}: {{ $qtd }} {{ $qtd === 1 ? 'consulta' : 'consultas' }}{{ $dia['bloqueios']->isNotEmpty() ? ', com bloqueio' : '' }}{{ $dia['compromissos']->isNotEmpty() ? ', '.($verPessoal ? $dia['compromissos']->pluck('titulo')->implode(', ') : 'médica indisponível') : '' }}">
                        <span @class(['inline-flex h-7 w-7 items-center justify-center rounded-full text-sm font-semibold', 'bg-primaria text-sobre-primaria' => $ehHoje])>{{ $dia['data']->day }}</span>
                        @if ($qtd)
                            <span class="mt-1 block rounded-md bg-primaria/15 px-1 text-center text-xs font-semibold text-primaria-escura sm:text-sm">
                                {{ $qtd }}<span class="hidden sm:inline"> {{ $qtd === 1 ? 'consulta' : 'consultas' }}</span>
                            </span>
                        @endif
                        @if ($dia['bloqueios']->isNotEmpty())
                            <span class="mt-1 hidden text-xs text-amber-950 sm:block">Bloqueio</span>
                        @endif
                        @foreach ($dia['compromissos']->take(2) as $c)
                            <span @class(['mt-1 block truncate rounded-md bg-suave px-1 text-xs font-medium', 'line-through opacity-70' => $c->repassado()])>
                                {{ $verPessoal ? $c->titulo : 'Indisponível' }}
                            </span>
                        @endforeach
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</x-layouts.painel>
