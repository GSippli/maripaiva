<x-layouts.publico titulo="Escolha o local">
    <x-publico.passo titulo="Onde você prefere ser atendido?" :voltar="route('inicio')" />

    <div class="space-y-3">
        @forelse ($locais as $local)
            <x-publico.opcao :href="route('agendar.tipo', ['local' => $local->id])" :titulo="$local->nome"
                             :detalhe="collect([$local->endereco, $local->cidade])->filter()->implode(' · ')" />
        @empty
            <x-publico.sem-horarios />
        @endforelse
    </div>
</x-layouts.publico>
