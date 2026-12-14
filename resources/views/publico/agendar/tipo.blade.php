<x-layouts.publico titulo="Tipo de consulta">
    <x-publico.passo titulo="Qual consulta você quer marcar?"
                     :voltar="$unicoLocal ? route('inicio') : route('agendar.local')" />

    @unless ($unicoLocal)
        <x-publico.resumo :local="$local" />
    @endunless

    <div class="space-y-3">
        @foreach ($tipos as $tipo)
            <x-publico.opcao :href="route('agendar.data', ['local' => $local->id, 'tipo' => $tipo->id])"
                             :titulo="$tipo->nome" :detalhe="$tipo->descricao" />
        @endforeach
    </div>
</x-layouts.publico>
