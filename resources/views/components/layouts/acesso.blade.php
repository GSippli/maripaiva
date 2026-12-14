@props(['titulo'])
{{-- Telas de acesso ao painel (entrar, esqueci a senha). --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <x-layouts.cabeca :titulo="$titulo" />
</head>
<body class="min-h-screen bg-fundo font-sans text-texto antialiased">
    <x-aviso-demonstracao />
    <main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-5 py-10">
        <div class="mb-8 text-center">
            @if ($tema->urlLogo() && ($tenant->marca['logo_com_nome'] ?? false))
                <img src="{{ $tema->urlLogo() }}" alt="" class="mx-auto h-16 w-auto">
                <p class="mt-2 font-titulo text-2xl font-semibold text-primaria-escura">{{ $tenant->nome }}</p>
            @elseif ($tema->urlLogo())
                <img src="{{ $tema->urlLogo() }}" alt="{{ $tenant->nome }}" class="mx-auto h-16 w-auto">
            @else
                <p class="font-titulo text-2xl font-semibold text-primaria-escura">{{ $tenant->nome }}</p>
            @endif
            <p class="mt-1 text-sm text-texto/75">Painel de agendamentos</p>
        </div>

        <div class="rounded-2xl border border-destaque/60 bg-white p-6 shadow-sm">
            <h1 class="mb-5 font-titulo text-xl font-semibold">{{ $titulo }}</h1>

            @if (session('status'))
                <div class="mb-5 rounded-lg bg-green-50 p-3 text-sm text-green-900" role="status">{{ session('status') }}</div>
            @endif

            {{ $slot }}
        </div>
    </main>
</body>
</html>
