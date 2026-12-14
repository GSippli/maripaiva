<x-layouts.painel titulo="Identidade visual">
    <x-painel.cabecalho titulo="Identidade visual" :voltar="route('painel.configuracoes.index')">
        <x-painel.link-botao variante="secundario" :href="route('agendar.inicio')" target="_blank">Ver página do paciente</x-painel.link-botao>
    </x-painel.cabecalho>

    @if ($avisos)
        <div class="mb-5 space-y-1 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-950" role="status">
            @foreach ($avisos as $aviso)<p>{{ $aviso }}</p>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('painel.configuracoes.marca.update') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-2">
        @csrf
        <div class="space-y-6">
            <fieldset class="space-y-4 rounded-2xl border border-destaque/60 bg-white p-5">
                <legend class="px-1 font-titulo text-lg font-semibold">Identificação</legend>
                <x-form.campo nome="nome" rotulo="Nome exibido" :valor="$tenant->nome" required ajuda="Ex.: Dra. Marianna Paiva" />
                <x-form.campo nome="especialidade" rotulo="Especialidade" :valor="$tenant->especialidade" />
                <x-form.campo nome="registro_profissional" rotulo="Registro profissional (rodapé)" :valor="$tenant->registro_profissional" ajuda="Ex.: CRM-RJ 000000" />
                <x-form.campo nome="nome_curto" rotulo="Nome curto do aplicativo" :valor="$tenant->configuracoes['nome_curto'] ?? null" maxlength="20" ajuda="Aparece embaixo do ícone no celular. Até 12 letras fica melhor." />
            </fieldset>

            <fieldset class="space-y-4 rounded-2xl border border-destaque/60 bg-white p-5">
                <legend class="px-1 font-titulo text-lg font-semibold">Logo</legend>
                @if ($tema->urlLogo())
                    <img src="{{ $tema->urlLogo() }}" alt="Logo atual" class="h-20 w-auto rounded border border-gray-200 bg-white p-2">
                @else
                    <p class="text-texto/80">Sem logo: a página mostra o nome em texto.</p>
                @endif
                <div class="space-y-1">
                    <label for="campo-logo" class="block font-medium">{{ $tema->urlLogo() ? 'Trocar logo' : 'Enviar logo' }}</label>
                    <input id="campo-logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="block w-full">
                    <p class="text-sm text-texto/75">PNG, JPG ou WEBP, até 1 MB. De preferência horizontal e com fundo transparente.</p>
                    @error('logo')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="logo_com_nome" value="1" @checked(old('logo_com_nome', $marca['logo_com_nome'] ?? false)) class="mt-1 h-5 w-5">
                    <span>Mostrar o nome ao lado do logo <span class="block text-sm text-texto/75">Marque se o logo for só um símbolo ou monograma, sem o nome escrito.</span></span>
                </label>
            </fieldset>
        </div>

        <div class="space-y-6">
            <fieldset class="space-y-3 rounded-2xl border border-destaque/60 bg-white p-5" x-data="{ cores: @js(collect(\App\Http\Controllers\Painel\Configuracoes\MarcaController::CORES)->keys()->mapWithKeys(fn ($c) => [$c => old($c, $marca[$c])])) }">
                <legend class="px-1 font-titulo text-lg font-semibold">Cores</legend>
                @foreach (\App\Http\Controllers\Painel\Configuracoes\MarcaController::CORES as $campo => $rotulo)
                    <div class="flex items-center gap-3">
                        <input type="color" x-model="cores.{{ $campo }}" aria-label="{{ $rotulo }} (seletor)" class="h-12 w-14 cursor-pointer rounded border border-gray-300 bg-white p-1">
                        <div class="flex-1">
                            <label for="campo-{{ $campo }}" class="block font-medium">{{ $rotulo }}</label>
                            <input id="campo-{{ $campo }}" name="{{ $campo }}" x-model="cores.{{ $campo }}" maxlength="7" pattern="#[0-9A-Fa-f]{6}"
                                   class="block w-36 rounded-lg border border-gray-300 bg-white px-3 py-2 font-mono uppercase">
                            @error($campo)<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                        </div>
                    </div>
                @endforeach

                <div class="mt-4 rounded-xl border border-gray-200 p-4" :style="`background:${cores.cor_fundo};color:${cores.cor_texto}`" aria-hidden="true">
                    <p class="mb-1 text-sm">Prévia (antes de salvar)</p>
                    <p class="font-titulo text-xl font-semibold">Agende sua consulta</p>
                    <div class="mt-2 rounded-lg p-2" :style="`background:${cores.cor_destaque}`">Horários disponíveis</div>
                    <span class="mt-3 inline-block rounded-xl px-4 py-2 font-semibold" :style="`background:${cores.cor_primaria};color:#fff`">Botão</span>
                </div>
                <p class="text-sm text-texto/75">O sistema ajusta automaticamente o contraste dos textos para leitura confortável.</p>
            </fieldset>

            <fieldset class="space-y-4 rounded-2xl border border-destaque/60 bg-white p-5">
                <legend class="px-1 font-titulo text-lg font-semibold">Fontes</legend>
                @foreach (['fonte_titulo' => 'Títulos', 'fonte_texto' => 'Texto'] as $campo => $rotulo)
                    <div class="space-y-1">
                        <label for="campo-{{ $campo }}" class="block font-medium">{{ $rotulo }}</label>
                        <select id="campo-{{ $campo }}" name="{{ $campo }}" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                            @foreach ($fontes as $chave => $fonte)
                                <option value="{{ $chave }}" @selected(old($campo, $marca[$campo]) === $chave)>{{ $fonte['nome'] ?? $chave }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </fieldset>

            <x-form.botao>Salvar identidade visual</x-form.botao>
        </div>
    </form>

    @if ($tema->urlLogo())
        <form method="POST" action="{{ route('painel.configuracoes.marca.logo.destroy') }}" class="mt-4" onsubmit="return confirm('Remover o logo?')">
            @csrf @method('DELETE')
            <button class="min-h-11 text-red-700 underline">Remover logo</button>
        </form>
    @endif
</x-layouts.painel>
