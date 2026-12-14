<x-layouts.painel titulo="Locais e horários">
    <x-painel.cabecalho titulo="Locais e horários" :voltar="route('painel.configuracoes.index')">
        <x-painel.link-botao :href="route('painel.configuracoes.locais.create')">Novo local</x-painel.link-botao>
    </x-painel.cabecalho>

    @forelse ($locais as $local)
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-destaque/60 bg-white p-4">
            <div>
                <p class="font-semibold">
                    {{ $local->nome }}
                    @unless ($local->ativo)<span class="ml-2 rounded bg-gray-200 px-2 py-0.5 text-sm font-normal">Inativo</span>@endunless
                </p>
                <p class="text-texto/80">{{ collect([$local->endereco, $local->cidade])->filter()->implode(' · ') ?: 'Endereço não informado' }}</p>
                <p class="text-sm {{ $local->horarios_count ? 'text-texto/75' : 'font-medium text-red-700' }}">
                    {{ $local->horarios_count ? $local->horarios_count.' faixa(s) de horário' : 'Sem horários: pacientes não conseguem marcar aqui' }}
                </p>
            </div>
            <div class="flex gap-2">
                <x-painel.link-botao variante="secundario" :href="route('painel.configuracoes.horarios.edit', $local)">Horários</x-painel.link-botao>
                <x-painel.link-botao variante="secundario" :href="route('painel.configuracoes.locais.edit', $local)">Editar</x-painel.link-botao>
            </div>
        </div>
    @empty
        <p class="rounded-2xl border border-dashed border-gray-300 p-6 text-center">Nenhum local cadastrado ainda.</p>
    @endforelse
</x-layouts.painel>
