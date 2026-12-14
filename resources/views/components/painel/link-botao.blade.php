@props(['href', 'variante' => 'primario'])
<a href="{{ $href }}" {{ $attributes->class([
    'inline-flex min-h-11 items-center justify-center rounded-xl px-4 font-semibold transition focus:outline-none focus-visible:ring-4 focus-visible:ring-primaria/40',
    'bg-primaria text-sobre-primaria hover:opacity-90' => $variante === 'primario',
    'border border-gray-300 bg-white text-texto hover:bg-gray-50' => $variante === 'secundario',
]) }}>{{ $slot }}</a>
