<x-layouts.publico>
    <section class="space-y-6 text-center">
        <h1 class="font-titulo text-3xl font-semibold text-primaria-escura sm:text-4xl">
            {{ $tenant->nome }}
        </h1>

        <p class="text-xl">{{ $tenant->configuracao('texto_boas_vindas') }}</p>

        <a href="{{ route('agendar.inicio') }}"
           class="inline-flex min-h-14 w-full items-center justify-center rounded-2xl bg-primaria px-6 text-xl font-semibold text-sobre-primaria shadow-sm transition hover:opacity-90 focus:outline-none focus-visible:ring-4 focus-visible:ring-primaria/40 sm:w-auto">
            Agendar consulta
        </a>

        <p class="text-base text-texto/80">
            Já tem consulta marcada? Use o link que você recebeu para cancelar ou remarcar.
        </p>
    </section>
</x-layouts.publico>
