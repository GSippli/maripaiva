<x-layouts.painel titulo="Termo de privacidade">
    <x-painel.cabecalho titulo="Termo de privacidade" :voltar="route('painel.configuracoes.index')">
        <x-painel.link-botao variante="secundario" :href="route('privacidade')" target="_blank">Ver como o paciente vê</x-painel.link-botao>
    </x-painel.cabecalho>

    <div class="grid gap-6 lg:grid-cols-[3fr_2fr]">
        <form method="POST" action="{{ route('painel.configuracoes.privacidade.store') }}" class="space-y-4 rounded-2xl border border-destaque/60 bg-white p-5">
            @csrf
            <h2 class="font-titulo text-lg font-semibold">Versão {{ $vigente->versao }} (vigente desde {{ \App\Support\DataLocal::local($vigente->vigente_desde)->format('d/m/Y') }})</h2>
            <p class="text-sm text-texto/80">
                Ao salvar, é criada uma <strong>nova versão</strong>; as anteriores ficam guardadas, porque cada aceite
                aponta para a versão que o paciente leu. Formatação simples: <code># Título</code>, <code>**negrito**</code>, listas com <code>-</code>.
                Recomendamos revisão jurídica do texto.
            </p>
            <div class="space-y-1">
                <label for="campo-texto" class="block font-medium">Texto do termo</label>
                <textarea id="campo-texto" name="texto" rows="22" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3 font-mono text-sm">{{ old('texto', $vigente->texto) }}</textarea>
                @error('texto')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
            </div>
            <x-form.botao>Publicar nova versão</x-form.botao>
        </form>

        <section class="rounded-2xl border border-destaque/60 bg-white p-5">
            <h2 class="mb-3 font-titulo text-lg font-semibold">Versões</h2>
            <ul class="space-y-2">
                @foreach ($versoes as $v)
                    <li>Versão {{ $v->versao }} — desde {{ \App\Support\DataLocal::local($v->vigente_desde)->format('d/m/Y H:i') }}
                        <span class="text-sm text-texto/75">({{ $v->aceites_count }} {{ $v->aceites_count === 1 ? 'aceite' : 'aceites' }})</span></li>
                @endforeach
            </ul>
        </section>
    </div>
</x-layouts.painel>
