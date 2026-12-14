<x-layouts.publico titulo="Remarcar consulta">
    <x-publico.passo titulo="Escolha o novo dia" :voltar="route('consulta.ver', $token)" />

    <p class="mb-4 text-lg">Consulta atual: <strong>{{ ucfirst(\App\Support\DataLocal::porExtenso($agendamento->inicio)) }}, às {{ \App\Support\DataLocal::local($agendamento->inicio)->format('H:i') }}</strong></p>

    <div class="space-y-3">
        @forelse ($dias as $dia)
            <x-publico.opcao :href="route('consulta.remarcar', [$token, 'data' => $dia->format('Y-m-d')])"
                             :titulo="ucfirst($dia->locale('pt_BR')->translatedFormat('l'))"
                             :detalhe="$dia->locale('pt_BR')->translatedFormat('j \d\e F')" />
        @empty
            <x-publico.sem-horarios />
        @endforelse
    </div>
</x-layouts.publico>
