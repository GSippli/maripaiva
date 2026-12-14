<x-layouts.painel :titulo="$tipo->exists ? 'Editar tipo de consulta' : 'Novo tipo de consulta'">
    <x-painel.cabecalho :titulo="$tipo->exists ? 'Editar tipo de consulta' : 'Novo tipo de consulta'" :voltar="route('painel.configuracoes.tipos.index')" />

    <form method="POST" class="max-w-xl space-y-5 rounded-2xl border border-destaque/60 bg-white p-6"
          action="{{ $tipo->exists ? route('painel.configuracoes.tipos.update', $tipo) : route('painel.configuracoes.tipos.store') }}">
        @csrf
        @if ($tipo->exists) @method('PUT') @endif

        <x-form.campo nome="nome" rotulo="Nome" :valor="$tipo->nome" ajuda="Ex.: Primeira consulta, Retorno" required />
        <x-form.campo nome="descricao" rotulo="Descrição curta (opcional)" :valor="$tipo->descricao" ajuda="Aparece para o paciente abaixo do nome." />
        <x-form.campo nome="duracao_minutos" rotulo="Duração (minutos)" tipo="number" min="5" max="480" step="5" :valor="$tipo->duracao_minutos" required />
        <x-form.campo nome="ordem" rotulo="Ordem de exibição" tipo="number" min="0" :valor="$tipo->ordem ?? 0" />

        <fieldset class="space-y-1">
            <legend class="font-medium">Locais de atendimento</legend>
            <p class="text-sm text-texto/75">Se nenhum for marcado, o tipo é atendido em todos os locais.</p>
            @php($selecionados = old('locais', $tipo->exists ? $tipo->locais->pluck('id')->all() : []))
            @forelse ($locais as $local)
                <x-form.caixa nome="locais[]" :valor="$local->id" :rotulo="$local->nome" :marcado="in_array($local->id, array_map('intval', $selecionados))" />
            @empty
                <p class="text-sm">Nenhum local cadastrado.</p>
            @endforelse
            @error('locais.*')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
        </fieldset>

        <x-form.caixa nome="agendamento_online" rotulo="Paciente pode marcar pela internet"
                      ajuda="Desmarque para tipos que só a secretária marca (ex.: encaixe)." :marcado="old('agendamento_online', $tipo->agendamento_online)" />
        <x-form.caixa nome="ativo" rotulo="Ativo" :marcado="old('ativo', $tipo->ativo)" />

        <x-form.botao>Salvar</x-form.botao>
    </form>

    @if ($tipo->exists)
        <form method="POST" action="{{ route('painel.configuracoes.tipos.destroy', $tipo) }}" class="mt-6"
              onsubmit="return confirm('Excluir este tipo? Se houver agendamentos no histórico, ele será apenas desativado.')">
            @csrf @method('DELETE')
            <x-form.botao variante="perigo">Excluir tipo</x-form.botao>
        </form>
    @endif
</x-layouts.painel>
