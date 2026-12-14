@props(['status'])
{{-- Etiqueta de status do agendamento. Cores semânticas (não são da marca), com contraste AA. --}}
<span {{ $attributes->class([
    'inline-flex items-center rounded-full px-2.5 py-0.5 text-sm font-semibold',
    'bg-sky-100 text-sky-900' => $status === \App\Enums\StatusAgendamento::Agendado,
    'bg-green-100 text-green-900' => $status === \App\Enums\StatusAgendamento::Confirmado,
    'bg-gray-800 text-white' => $status === \App\Enums\StatusAgendamento::Compareceu,
    'bg-amber-100 text-amber-900' => $status === \App\Enums\StatusAgendamento::Faltou,
    'bg-red-100 text-red-900' => $status === \App\Enums\StatusAgendamento::Cancelado,
]) }}>{{ $status->rotulo() }}</span>
