<x-layouts.painel titulo="Configurações">
    <x-painel.cabecalho titulo="Configurações" />

    @php
        $secoes = [
            ['rota' => 'painel.configuracoes.marca.edit', 'titulo' => 'Identidade visual', 'texto' => 'Nome, logo, cores e fontes da página e do aplicativo.'],
            ['rota' => 'painel.configuracoes.locais.index', 'titulo' => 'Locais e horários', 'texto' => 'Endereços de atendimento e os dias e horários de cada um.'],
            ['rota' => 'painel.configuracoes.tipos.index', 'titulo' => 'Tipos de consulta', 'texto' => 'Nome, duração e onde cada tipo é atendido.'],
            ['rota' => 'painel.configuracoes.bloqueios.index', 'titulo' => 'Bloqueios', 'texto' => 'Férias, feriados e outros períodos sem atendimento.'],
            ['rota' => 'painel.configuracoes.regras.edit', 'titulo' => 'Regras e textos', 'texto' => 'Antecedência, prazo de cancelamento, textos e contatos.'],
            ['rota' => 'painel.configuracoes.privacidade.edit', 'titulo' => 'Termo de privacidade', 'texto' => 'Texto que o paciente aceita ao agendar (LGPD). Cada alteração vira uma nova versão.'],
        ];
    @endphp

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($secoes as $secao)
            <a href="{{ route($secao['rota']) }}" class="block rounded-2xl border border-destaque/60 bg-white p-5 shadow-sm transition hover:border-primaria/50">
                <h2 class="font-titulo text-lg font-semibold text-primaria-escura">{{ $secao['titulo'] }}</h2>
                <p class="mt-1 text-texto/80">{{ $secao['texto'] }}</p>
            </a>
        @endforeach
    </div>
</x-layouts.painel>
