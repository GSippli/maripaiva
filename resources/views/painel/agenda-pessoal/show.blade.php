@php
    use App\Support\DataLocal;
    $ini = DataLocal::local($c->inicio);
    $fim = DataLocal::local($c->fim);
    $conflitosLista = session('conflitos') ?? $conflitos->map(fn ($a) => ['id' => $a->id, 'quando' => DataLocal::local($a->inicio)->format('d/m H:i'), 'paciente' => $a->paciente->nome, 'local' => $a->local->nome])->all();
@endphp
<x-layouts.painel :titulo="$c->titulo">
    <x-painel.cabecalho :titulo="$c->titulo" :voltar="route('painel.inicio', ['data' => $ini->format('Y-m-d')])">
        <x-painel.link-botao variante="secundario" :href="route('painel.agenda-pessoal.edit', $c)">Editar</x-painel.link-botao>
    </x-painel.cabecalho>

    @include('painel.agenda-pessoal._conflitos', ['lista' => $conflitosLista])

    <div class="grid gap-6 lg:grid-cols-[3fr_2fr]">
        <section @class(['space-y-2 rounded-2xl border border-destaque/60 p-6', 'bg-suave' => ! $c->repassado(), 'bg-white' => $c->repassado()])>
            <p class="text-sm font-semibold uppercase tracking-wide text-texto/75">{{ $c->tipo->rotulo() }}</p>
            <p class="text-xl font-semibold">{{ ucfirst(DataLocal::porExtenso($c->inicio)) }}</p>
            <p class="text-lg tabular-nums">{{ $ini->format('H:i') }} às {{ $fim->format('H:i') }}@if (! $ini->isSameDay($fim)) do dia {{ $fim->format("d/m") }} @endif · {{ str_replace('.', ',', $c->horas()) }}h</p>
            @if ($c->lugar)<p>{{ $c->lugar }}</p>@endif
            @if ($c->cobrindo_colega)<p>Cobrindo plantão de <strong>{{ $c->cobrindo_colega }}</strong></p>@endif
            <p class="text-sm">{{ $c->ocupaAgenda() ? 'Consultas bloqueadas neste horário.' : 'Não bloqueia consultas.' }}</p>
            @if ($c->observacao)<p class="whitespace-pre-line border-t border-destaque/60 pt-2">{{ $c->observacao }}</p>@endif
            @if ($c->serie)
                <p class="border-t border-destaque/60 pt-2 text-sm">{{ $c->serie->descricaoRepeticao() }}.
                    <a class="font-semibold underline" href="{{ route('painel.agenda-pessoal.serie.edit', $c->serie) }}">Editar repetição</a></p>
            @endif
        </section>

        <div class="space-y-6">
            <section class="rounded-2xl border border-destaque/60 bg-white p-5">
                <h2 class="mb-2 font-titulo text-lg font-semibold">Repassar para um colega</h2>
                @if ($c->repassado())
                    <p>Repassado para <strong>{{ $c->repassado_para }}</strong>@if ($c->repassado_contato) ({{ $c->repassado_contato }})@endif em {{ DataLocal::local($c->repassado_em)->format('d/m/Y') }}.</p>
                    <p class="mt-1 text-sm text-texto/80">O horário ficou livre para consultas e sai do calendário do celular.</p>
                    <form method="POST" action="{{ route('painel.agenda-pessoal.repassar.desfazer', $c) }}" class="mt-3">
                        @csrf @method('DELETE')
                        <x-form.botao variante="secundario">Desfazer repasse</x-form.botao>
                    </form>
                @else
                    <form method="POST" action="{{ route('painel.agenda-pessoal.repassar', $c) }}" class="space-y-3">
                        @csrf
                        <x-form.campo nome="colega" rotulo="Nome do colega" maxlength="120" required />
                        <x-form.campo nome="contato" rotulo="Telefone ou contato (opcional)" maxlength="40" />
                        <x-form.botao variante="secundario">Marcar como repassado</x-form.botao>
                    </form>
                @endif
            </section>

            <section class="rounded-2xl border border-destaque/60 bg-white p-5">
                <h2 class="mb-2 font-titulo text-lg font-semibold">Remover</h2>
                <form method="POST" action="{{ route('painel.agenda-pessoal.destroy', $c) }}">
                    @csrf @method('DELETE')
                    <x-form.botao variante="perigo">{{ $c->serie_id ? 'Remover só este dia' : 'Remover da agenda' }}</x-form.botao>
                </form>
                @if ($c->serie)
                    <form method="POST" action="{{ route('painel.agenda-pessoal.serie.encerrar', $c->serie) }}" class="mt-4 space-y-2 border-t border-destaque/60 pt-4">
                        @csrf
                        <x-form.campo nome="a_partir_de" rotulo="Encerrar a repetição a partir de" tipo="date" :valor="$ini->format('Y-m-d')" required />
                        <x-form.botao variante="secundario">Encerrar repetição</x-form.botao>
                    </form>
                @endif
            </section>
        </div>
    </div>
</x-layouts.painel>
