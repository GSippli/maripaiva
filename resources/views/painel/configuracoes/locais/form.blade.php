<x-layouts.painel :titulo="$local->exists ? 'Editar local' : 'Novo local'">
    <x-painel.cabecalho :titulo="$local->exists ? 'Editar local' : 'Novo local'" :voltar="route('painel.configuracoes.locais.index')" />

    <form method="POST" class="max-w-xl space-y-5 rounded-2xl border border-destaque/60 bg-white p-6"
          action="{{ $local->exists ? route('painel.configuracoes.locais.update', $local) : route('painel.configuracoes.locais.store') }}">
        @csrf
        @if ($local->exists) @method('PUT') @endif

        <x-form.campo nome="nome" rotulo="Nome" :valor="$local->nome" ajuda="Como o paciente vai ver. Ex.: Consultório Niterói" required />
        <x-form.campo nome="endereco" rotulo="Endereço" :valor="$local->endereco" />
        <x-form.campo nome="cidade" rotulo="Cidade" :valor="$local->cidade" />
        <x-form.campo nome="instrucoes" rotulo="Instruções para o paciente" :valor="$local->instrucoes" ajuda="Ex.: Sala 302. Apresente um documento na portaria." />
        <x-form.campo nome="link_mapa" rotulo="Link do mapa (opcional)" tipo="url" :valor="$local->link_mapa" ajuda="Link do Google Maps ou similar, começando com https://" />
        <x-form.campo nome="ordem" rotulo="Ordem de exibição" tipo="number" min="0" :valor="$local->ordem ?? 0" />
        <x-form.caixa nome="ativo" rotulo="Ativo" ajuda="Desmarque para parar de oferecer este local." :marcado="old('ativo', $local->ativo)" />

        <div class="flex flex-wrap gap-3">
            <x-form.botao>Salvar</x-form.botao>
        </div>
    </form>

    @if ($local->exists)
        <form method="POST" action="{{ route('painel.configuracoes.locais.destroy', $local) }}" class="mt-6"
              onsubmit="return confirm('Excluir este local? Se houver agendamentos no histórico, ele será apenas desativado.')">
            @csrf @method('DELETE')
            <x-form.botao variante="perigo">Excluir local</x-form.botao>
        </form>
    @endif
</x-layouts.painel>
