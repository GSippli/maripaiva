@props(['href', 'titulo', 'detalhe' => null])
{{-- Opção grande e fácil de tocar. --}}
<a href="{{ $href }}" {{ $attributes->class('flex min-h-16 items-center justify-between gap-4 rounded-2xl border-2 border-destaque bg-white px-5 py-4 shadow-sm transition hover:border-primaria focus:outline-none focus-visible:ring-4 focus-visible:ring-primaria/40') }}>
    <span>
        <span class="block text-xl font-semibold">{{ $titulo }}</span>
        @if ($detalhe)<span class="block text-base text-texto/80">{{ $detalhe }}</span>@endif
    </span>
    <span aria-hidden="true" class="text-2xl text-primaria-escura">&rsaquo;</span>
</a>
