@props(['variante' => 'primario'])
<button {{ $attributes->merge(['type' => 'submit'])->class([
    'inline-flex min-h-12 items-center justify-center rounded-xl px-5 font-semibold transition focus:outline-none focus-visible:ring-4 focus-visible:ring-primaria/40 disabled:opacity-60',
    'bg-primaria text-sobre-primaria hover:opacity-90' => $variante === 'primario',
    'border border-gray-300 bg-white text-texto hover:bg-gray-50' => $variante === 'secundario',
    'bg-red-700 text-white hover:bg-red-800' => $variante === 'perigo',
]) }}>
    {{ $slot }}
</button>
