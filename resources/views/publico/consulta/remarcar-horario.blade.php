<x-layouts.publico titulo="Remarcar consulta">
    <x-publico.passo :titulo="'Novo horário: '.\App\Support\DataLocal::porExtenso($dia)" :voltar="route('consulta.remarcar', $token)" />

    @if ($horarios)
        <form method="POST" action="{{ route('consulta.remarcar.salvar', $token) }}">
            @csrf
            <p class="mb-3 text-lg">Toque no novo horário:</p>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($horarios as $horario)
                    <button type="submit" name="inicio" value="{{ $horario->format('Y-m-d\TH:i') }}"
                            class="flex min-h-16 items-center justify-center rounded-2xl border-2 border-destaque bg-white text-2xl font-semibold shadow-sm hover:border-primaria focus:outline-none focus-visible:ring-4 focus-visible:ring-primaria/40">
                        {{ $horario->format('H:i') }}
                    </button>
                @endforeach
            </div>
        </form>
    @else
        <p class="text-lg">Não há horários livres neste dia. <a class="font-semibold text-primaria-escura underline" href="{{ route('consulta.remarcar', $token) }}">Escolher outro dia</a></p>
    @endif
</x-layouts.publico>
