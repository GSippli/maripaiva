{{-- Páginas de erro: não dependem do cliente (podem aparecer antes de ele ser identificado). --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('titulo')</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f9fafb; color: #111827; margin: 0; display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 1.5rem; }
        main { max-width: 32rem; text-align: center; font-size: 1.15rem; line-height: 1.6; }
        h1 { font-size: 1.6rem; margin-bottom: .5rem; }
        a { color: #1f2937; font-weight: 600; }
    </style>
</head>
<body>
    <main>
        <h1>@yield('titulo')</h1>
        <p>@yield('mensagem')</p>
        <p><a href="/">Voltar ao início</a></p>
    </main>
</body>
</html>
