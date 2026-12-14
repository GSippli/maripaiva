<x-layouts.publico titulo="Consulta agendada">
    <div class="mb-6 rounded-2xl bg-green-50 p-5 text-green-950" role="status">
        <p class="font-titulo text-2xl font-semibold">Consulta agendada!</p>
        @if ($whatsapp)
            <p class="mt-1 text-lg">Você vai receber a confirmação e um lembrete no WhatsApp.</p>
        @endif
    </div>

    <x-publico.resumo :local="$agendamento->local" :tipo="$agendamento->tipoConsulta" :inicio="$agendamento->inicio" />

    @if ($agendamento->local->instrucoes)
        <p class="mb-6 text-lg">{{ $agendamento->local->instrucoes }}</p>
    @endif

    <section class="mb-6 space-y-3 rounded-2xl border-2 border-destaque bg-white p-5" x-data="{ copiado: false }">
        <h2 class="text-xl font-semibold">Guarde este link</h2>
        <p class="text-lg">Com ele você pode <strong>cancelar ou remarcar</strong> a consulta.</p>
        <p class="break-all rounded-lg bg-fundo p-3 text-base" id="link-consulta">{{ $link }}</p>
        <button type="button" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl border-2 border-primaria px-4 text-lg font-semibold text-primaria-escura"
                x-on:click="navigator.clipboard.writeText(@js($link)).then(() => copiado = true)">
            <span x-show="!copiado">Copiar link</span>
            <span x-show="copiado" x-cloak>Link copiado!</span>
        </button>
    </section>

    <div class="space-y-3">
        <a href="{{ route('consulta.calendario', basename($link)) }}"
           class="inline-flex min-h-14 w-full items-center justify-center rounded-2xl bg-primaria px-6 py-2 text-center text-xl font-semibold text-sobre-primaria">
            Adicionar ao calendário do celular
        </a>
        <a href="{{ $link }}" class="inline-flex min-h-14 w-full items-center justify-center rounded-2xl border-2 border-destaque bg-white px-6 text-lg font-semibold">
            Ver minha consulta
        </a>
    </div>
</x-layouts.publico>
