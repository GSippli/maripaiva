@props(['titulo', 'voltar' => null, 'passo' => null])
{{-- Cabeçalho de cada passo do agendamento: voltar, indicação de etapa e pergunta. --}}
<div class="mb-6">
    @if ($voltar)
        <a href="{{ $voltar }}" class="mb-3 inline-flex min-h-12 items-center gap-1 text-lg font-medium text-primaria-escura underline">
            <span aria-hidden="true">&larr;</span> Voltar
        </a>
    @endif
    @if ($passo)
        <p class="text-base text-texto/75">{{ $passo }}</p>
    @endif
    <h1 class="font-titulo text-2xl font-semibold leading-snug sm:text-3xl">{{ $titulo }}</h1>
</div>

@if (session('aviso'))
    <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-950" role="alert">{{ session('aviso') }}</div>
@endif
