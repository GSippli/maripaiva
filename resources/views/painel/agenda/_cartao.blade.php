{{-- Cartão de um agendamento na visão do dia, com ações rápidas de status. --}}
@php
    use App\Enums\StatusAgendamento;
    $ini = \App\Support\DataLocal::local($a->inicio);
    $fim = \App\Support\DataLocal::local($a->fim);
    $cancelado = $a->status === StatusAgendamento::Cancelado;
@endphp
<article @class(['rounded-2xl border bg-white p-4', 'border-destaque/60' => ! $cancelado, 'border-gray-200 opacity-70' => $cancelado])>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <a href="{{ route('painel.agendamentos.show', $a) }}" class="group flex gap-4">
            <div class="min-w-16 text-center">
                <p class="text-xl font-bold tabular-nums">{{ $ini->format('H:i') }}</p>
                <p class="text-sm text-texto/70 tabular-nums">{{ $fim->format('H:i') }}</p>
            </div>
            <div>
                <p class="text-lg font-semibold group-hover:underline @if($cancelado) line-through @endif">{{ $a->paciente->nome }}</p>
                <p class="text-texto/80">{{ $a->tipoConsulta->nome }} · {{ $a->local->nome }}</p>
                <p class="text-sm text-texto/70">{{ \App\Support\Telefone::formatar($a->paciente->telefone) }}
                    @if ($a->origem === \App\Enums\OrigemAgendamento::Online) · marcado online @endif</p>
                @if ($a->observacao)
                    <p class="mt-1 text-sm italic text-texto/80">“{{ \Illuminate\Support\Str::limit($a->observacao, 120) }}”</p>
                @endif
            </div>
        </a>
        <x-painel.status :status="$a->status" />
    </div>

    @unless ($cancelado)
        <div class="mt-3 flex flex-wrap gap-2 border-t border-destaque/40 pt-3">
            @foreach ([StatusAgendamento::Confirmado, StatusAgendamento::Compareceu, StatusAgendamento::Faltou] as $s)
                @if ($a->status !== $s)
                    <form method="POST" action="{{ route('painel.agendamentos.status', $a) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $s->value }}">
                        <button class="min-h-11 rounded-lg border border-gray-300 px-3 text-sm font-medium hover:bg-gray-50">
                            {{ match ($s) { StatusAgendamento::Confirmado => 'Confirmar', StatusAgendamento::Compareceu => 'Compareceu', default => 'Faltou' } }}
                        </button>
                    </form>
                @endif
            @endforeach
        </div>
    @endunless
</article>
