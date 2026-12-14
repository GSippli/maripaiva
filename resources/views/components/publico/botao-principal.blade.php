{{-- Botão principal do fluxo do paciente: grande e com bom contraste. --}}
<button {{ $attributes->merge(['type' => 'submit'])->class('inline-flex min-h-14 w-full items-center justify-center rounded-2xl bg-primaria px-6 text-xl font-semibold text-sobre-primaria shadow-sm transition hover:opacity-90 focus:outline-none focus-visible:ring-4 focus-visible:ring-primaria/40') }}>
    {{ $slot }}
</button>
