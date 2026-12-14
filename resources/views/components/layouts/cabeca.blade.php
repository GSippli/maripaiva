@props(['titulo' => null])
{{-- <head> comum: tema do cliente (cores e fontes) e assets compilados. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="{{ $tema->corPrimaria() }}">
<meta name="robots" content="noindex">
<link rel="manifest" href="{{ route('aplicativo.manifesto', [], false) }}">
<link rel="icon" href="{{ route('aplicativo.icone-svg', [], false) }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ route('aplicativo.icone', ['tamanho' => 180], false) }}">
<meta name="apple-mobile-web-app-title" content="{{ $tenant->configuracao('nome_curto', \Illuminate\Support\Str::limit($tenant->nome, 12, '')) }}">
<title>{{ $titulo ? $titulo.' · ' : '' }}{{ $tenant->nome }}</title>
@vite(['resources/css/app.css', 'resources/js/app.js', ...$tema->arquivosDeFonte()])
<style>{!! $tema->css() !!}</style>
