<x-layouts.publico titulo="Escolha o horário">
    <x-publico.passo :titulo="'Horários de '.\App\Support\DataLocal::porExtenso($data)"
                     :voltar="route('agendar.data', ['local' => $local->id, 'tipo' => $tipo->id])" />

    <x-publico.resumo :local="$local" :tipo="$tipo" />

    <p class="mb-3 text-lg">Toque no horário desejado:</p>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        @foreach ($horarios as $horario)
            <a href="{{ route('agendar.telefone', ['local' => $local->id, 'tipo' => $tipo->id, 'inicio' => $horario->format('Y-m-d\TH:i')]) }}"
               class="flex min-h-16 items-center justify-center rounded-2xl border-2 border-destaque bg-white text-2xl font-semibold shadow-sm transition hover:border-primaria focus:outline-none focus-visible:ring-4 focus-visible:ring-primaria/40">
                {{ $horario->format('H:i') }}
            </a>
        @endforeach
    </div>
</x-layouts.publico>
