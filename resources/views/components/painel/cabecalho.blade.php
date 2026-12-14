@props(['titulo', 'voltar' => null])
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        @if ($voltar)
            <a href="{{ $voltar }}" class="text-sm text-primaria-escura underline">&larr; Voltar</a>
        @endif
        <h1 class="font-titulo text-2xl font-semibold">{{ $titulo }}</h1>
    </div>
    <div class="flex flex-wrap gap-2">{{ $slot }}</div>
</div>
