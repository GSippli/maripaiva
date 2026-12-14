@props(['titulo' => null])
{{-- <head> comum: tema do cliente (cores e fontes) e assets compilados. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="{{ $tema->corPrimaria() }}">
<meta name="robots" content="noindex">
<title>{{ $titulo ? $titulo.' · ' : '' }}{{ $tenant->nome }}</title>
@vite(['resources/css/app.css', 'resources/js/app.js', ...$tema->arquivosDeFonte()])
<style>{!! $tema->css() !!}</style>
