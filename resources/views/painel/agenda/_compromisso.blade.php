{{-- Plantão/compromisso na agenda. A secretária vê só "Médica indisponível" e o horário. --}}
@php
    $ini = \App\Support\DataLocal::local($c->inicio);
    $fim = \App\Support\DataLocal::local($c->fim);
    $horario = $ini->format('H:i').'–'.$fim->format('H:i').(! $ini->isSameDay($fim) ? ' ('.$fim->format('d/m').')' : '');
@endphp
@if ($verPessoal)
    <a href="{{ route('painel.agenda-pessoal.show', $c) }}"
       @class(['block rounded-xl border border-destaque/60 hover:ring-2 hover:ring-primaria/30', 'mb-3 p-4' => $completo, 'mb-2 p-2 text-sm' => ! $completo, 'bg-suave' => ! $c->repassado(), 'bg-white opacity-80' => $c->repassado()])>
        <span class="font-semibold tabular-nums">{{ $horario }}</span>
        <span @class(['font-medium', 'line-through' => $c->repassado()])>{{ $c->titulo }}</span>
        @if ($completo)
            <span class="block text-sm text-texto/80">{{ $c->tipo->rotulo() }}@if ($c->lugar && $c->lugar !== $c->titulo) · {{ $c->lugar }}@endif
                @if ($c->cobrindo_colega) · cobrindo {{ $c->cobrindo_colega }}@endif
                @if (! $c->bloqueia_agenda) · não bloqueia consultas @endif</span>
        @endif
        @if ($c->repassado())<span class="block text-sm">Repassado para {{ $c->repassado_para }}</span>@endif
    </a>
@else
    <p @class(['rounded-xl bg-suave', 'mb-3 p-4' => $completo, 'mb-2 p-2 text-sm' => ! $completo])>
        <span class="font-semibold tabular-nums">{{ $horario }}</span> Médica indisponível
    </p>
@endif
