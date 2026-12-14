@props(['titulo' => null])
{{-- Layout das páginas públicas (pacientes). Tudo vem do cliente atual: nome, cores, fontes, logo. --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <x-layouts.cabeca :titulo="$titulo" />
</head>
<body class="min-h-screen bg-fundo font-sans text-lg text-texto antialiased">
    <x-aviso-demonstracao />
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:rounded focus:bg-white focus:p-3">
        Ir para o conteúdo
    </a>

    <header class="border-b border-destaque/60 bg-white/70">
        <div class="mx-auto flex max-w-2xl items-center gap-4 px-5 py-4">
            @if ($tema->urlLogo() && ($tenant->marca['logo_com_nome'] ?? false))
                <img src="{{ $tema->urlLogo() }}" alt="" class="h-14 w-auto">
                <div>
                    <p class="font-titulo text-2xl font-semibold leading-tight text-primaria-escura">{{ $tenant->nome }}</p>
                    @if ($tenant->especialidade)
                        <p class="text-base text-texto/80">{{ $tenant->especialidade }}</p>
                    @endif
                </div>
            @elseif ($tema->urlLogo())
                <img src="{{ $tema->urlLogo() }}" alt="{{ $tenant->nome }}" class="h-14 w-auto">
            @else
                <div>
                    <p class="font-titulo text-2xl font-semibold leading-tight text-primaria-escura">{{ $tenant->nome }}</p>
                    @if ($tenant->especialidade)
                        <p class="text-base text-texto/80">{{ $tenant->especialidade }}</p>
                    @endif
                </div>
            @endif
        </div>
    </header>

    <main id="conteudo" class="mx-auto max-w-2xl px-5 py-8">
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-2xl space-y-1 px-5 pb-10 text-base text-texto/80">
        @if ($tenant->configuracao('texto_rodape'))
            <p>{{ $tenant->configuracao('texto_rodape') }}</p>
        @endif
        <p><a href="{{ route('privacidade') }}" class="underline">Termo de privacidade</a></p>
        @if ($tenant->registro_profissional)
            <p>{{ $tenant->nome }} · {{ $tenant->registro_profissional }}</p>
        @endif
    </footer>
</body>
</html>
