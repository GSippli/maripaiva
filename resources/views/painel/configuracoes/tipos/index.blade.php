<x-layouts.painel titulo="Tipos de consulta">
    <x-painel.cabecalho titulo="Tipos de consulta" :voltar="route('painel.configuracoes.index')">
        <x-painel.link-botao :href="route('painel.configuracoes.tipos.create')">Novo tipo</x-painel.link-botao>
    </x-painel.cabecalho>

    @forelse ($tipos as $tipo)
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-destaque/60 bg-white p-4">
            <div>
                <p class="font-semibold">
                    {{ $tipo->nome }} <span class="font-normal text-texto/75">· {{ $tipo->duracaoFormatada() }}</span>
                    @unless ($tipo->ativo)<span class="ml-2 rounded bg-gray-200 px-2 py-0.5 text-sm font-normal">Inativo</span>@endunless
                    @unless ($tipo->agendamento_online)<span class="ml-2 rounded bg-amber-100 px-2 py-0.5 text-sm font-normal">Só pelo painel</span>@endunless
                </p>
                <p class="text-sm text-texto/75">
                    {{ $tipo->locais->isEmpty() ? 'Atendido em todos os locais' : 'Locais: '.$tipo->locais->pluck('nome')->implode(', ') }}
                </p>
            </div>
            <x-painel.link-botao variante="secundario" :href="route('painel.configuracoes.tipos.edit', $tipo)">Editar</x-painel.link-botao>
        </div>
    @empty
        <p class="rounded-2xl border border-dashed border-gray-300 p-6 text-center">Nenhum tipo de consulta cadastrado ainda.</p>
    @endforelse
</x-layouts.painel>
