{{-- Consultas que caem no horário de um plantão/compromisso. Não são canceladas sozinhas. --}}
@if (! empty($lista) && count($lista))
    <div class="mb-5 rounded-xl border border-amber-400 bg-amber-50 p-4 text-amber-950" role="alert">
        <p class="font-semibold">Atenção: {{ count($lista) === 1 ? 'há 1 consulta marcada' : 'há '.count($lista).' consultas marcadas' }} neste horário.</p>
        <p class="text-sm">Elas não foram canceladas. Remarque ou cancele se precisar.</p>
        <ul class="mt-2 space-y-1">
            @foreach ($lista as $a)
                <li><a class="underline" href="{{ route('painel.agendamentos.show', $a['id']) }}">{{ $a['quando'] }} · {{ $a['paciente'] }} · {{ $a['local'] }}</a></li>
            @endforeach
        </ul>
    </div>
@endif
