<x-layouts.publico titulo="Escolha a data">
    @php($voltar = $pularTipo ? route('agendar.inicio') : route('agendar.tipo', ['local' => $local->id]))
    <x-publico.passo titulo="Qual dia é melhor para você?" :voltar="$voltar" />

    <x-publico.resumo :local="$local" :tipo="$tipo" />

    @if ($dias)
        <div class="space-y-3">
            @foreach ($dias as $dia)
                <x-publico.opcao :href="route('agendar.horario', ['local' => $local->id, 'tipo' => $tipo->id, 'data' => $dia->format('Y-m-d')])"
                                 :titulo="ucfirst($dia->locale('pt_BR')->translatedFormat('l'))"
                                 :detalhe="$dia->locale('pt_BR')->translatedFormat('j \d\e F')" />
            @endforeach
        </div>

        <div class="mt-6 flex flex-col gap-3 sm:flex-row">
            @if ($pagina > 1)
                <a href="{{ route('agendar.data', ['local' => $local->id, 'tipo' => $tipo->id, 'pagina' => $pagina - 1]) }}"
                   class="inline-flex min-h-14 flex-1 items-center justify-center rounded-2xl border-2 border-destaque bg-white px-5 text-lg font-semibold">
                    Datas anteriores
                </a>
            @endif
            @if ($temMais)
                <a href="{{ route('agendar.data', ['local' => $local->id, 'tipo' => $tipo->id, 'pagina' => $pagina + 1]) }}"
                   class="inline-flex min-h-14 flex-1 items-center justify-center rounded-2xl border-2 border-destaque bg-white px-5 text-lg font-semibold">
                    Ver mais datas
                </a>
            @endif
        </div>
    @else
        <x-publico.sem-horarios />
    @endif
</x-layouts.publico>
