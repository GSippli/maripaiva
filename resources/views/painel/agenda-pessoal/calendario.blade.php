<x-layouts.painel titulo="Agenda no celular">
    <x-painel.cabecalho titulo="Agenda no celular" :voltar="route('painel.agenda-pessoal.index')" />

    <div class="max-w-2xl space-y-5">
        <p>Veja seus plantões, compromissos e consultas no calendário do celular (Google Agenda ou Calendário do iPhone). Ele se atualiza sozinho, mais ou menos a cada hora.</p>
        <p class="rounded-xl bg-suave p-3 text-sm">Por privacidade, as consultas aparecem <strong>sem o nome e o telefone do paciente</strong>, só o tipo de consulta e o local. Não compartilhe este link: quem tiver o link vê a sua agenda.</p>

        @if ($link)
            <div class="space-y-2 rounded-2xl border border-destaque/60 bg-white p-5" x-data="{ copiado: false }">
                <label for="link-calendario" class="block font-medium">Seu link privado</label>
                <input id="link-calendario" type="text" readonly value="{{ $link }}" class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-3 text-sm" @focus="$el.select()">
                <button type="button" class="inline-flex min-h-11 items-center rounded-xl border border-gray-300 bg-white px-4 font-semibold"
                        @click="navigator.clipboard.writeText(@js($link)).then(() => copiado = true)">
                    <span x-text="copiado ? 'Copiado!' : 'Copiar link'">Copiar link</span>
                </button>
            </div>

            <section class="space-y-2">
                <h2 class="font-titulo text-lg font-semibold">Como adicionar</h2>
                <p><strong>iPhone:</strong> Ajustes › Calendário › Contas › Adicionar conta › Outra › Adicionar calendário assinado, e cole o link.</p>
                <p><strong>Google Agenda (pelo computador):</strong> em “Outras agendas”, clique em + › Do URL, cole o link e adicione. Depois ela aparece também no celular.</p>
            </section>

            <div class="flex flex-wrap gap-3 border-t border-destaque/60 pt-4">
                <form method="POST" action="{{ route('painel.agenda-pessoal.calendario.gerar') }}">
                    @csrf
                    <x-form.botao variante="secundario">Gerar link novo</x-form.botao>
                </form>
                <form method="POST" action="{{ route('painel.agenda-pessoal.calendario.desligar') }}">
                    @csrf @method('DELETE')
                    <x-form.botao variante="perigo">Desligar</x-form.botao>
                </form>
            </div>
            <p class="text-sm text-texto/75">Gerar um link novo ou desligar faz o link antigo parar de funcionar (use se ele foi parar com outra pessoa).</p>
        @else
            <form method="POST" action="{{ route('painel.agenda-pessoal.calendario.gerar') }}">
                @csrf
                <x-form.botao>Criar meu link</x-form.botao>
            </form>
        @endif
    </div>
</x-layouts.painel>
