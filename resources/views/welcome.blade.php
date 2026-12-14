{{-- Página provisória da etapa 0. Será substituída pela página do cliente na etapa 1. --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-fundo font-sans text-texto antialiased">
    <main class="mx-auto flex min-h-screen max-w-xl flex-col items-center justify-center gap-4 p-6 text-center">
        <h1 class="font-titulo text-3xl font-semibold text-primaria-escura">{{ config('app.name') }}</h1>
        <p class="text-lg">Sistema de agendamento de consultas em construção.</p>
    </main>
</body>
</html>
