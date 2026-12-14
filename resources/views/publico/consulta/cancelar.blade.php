<x-layouts.publico titulo="Cancelar consulta">
    <x-publico.passo titulo="Tem certeza que quer cancelar?" :voltar="route('consulta.ver', $token)" />

    <x-publico.resumo :local="$agendamento->local" :tipo="$agendamento->tipoConsulta" :inicio="$agendamento->inicio" />

    <form method="POST" action="{{ route('consulta.cancelar.salvar', $token) }}" class="space-y-3">
        @csrf
        <button type="submit" class="inline-flex min-h-14 w-full items-center justify-center rounded-2xl bg-red-700 px-6 text-xl font-semibold text-white hover:bg-red-800">
            Sim, cancelar a consulta
        </button>
        <a href="{{ route('consulta.ver', $token) }}" class="inline-flex min-h-14 w-full items-center justify-center rounded-2xl border-2 border-destaque bg-white px-6 text-lg font-semibold">
            Não, manter a consulta
        </a>
    </form>
</x-layouts.publico>
