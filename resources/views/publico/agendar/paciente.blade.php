<x-layouts.publico titulo="Paciente">
    <x-publico.passo :titulo="$pacientes->isNotEmpty() ? 'Para quem é a consulta?' : 'Qual é o nome do paciente?'"
                     :voltar="route('agendar.telefone', ['local' => $rascunho['local'], 'tipo' => $rascunho['tipo'], 'inicio' => $rascunho['inicio']])" />

    <form method="POST" action="{{ route('agendar.paciente.salvar') }}" class="space-y-6" novalidate
          x-data="{ escolha: @js(old('paciente', $pacientes->isNotEmpty() ? (string) $pacientes->first()->id : 'novo')) }">
        @csrf

        @if ($pacientes->isNotEmpty())
            <p class="text-lg">Encontramos cadastro com o telefone <strong>{{ $telefone }}</strong>. Escolha o paciente ou cadastre outra pessoa:</p>

            <fieldset class="space-y-3">
                <legend class="sr-only">Paciente</legend>
                @foreach ($pacientes as $paciente)
                    <label class="flex min-h-16 cursor-pointer items-center gap-4 rounded-2xl border-2 bg-white px-5 py-3 text-xl font-semibold"
                           :class="escolha === '{{ $paciente->id }}' ? 'border-primaria' : 'border-destaque'">
                        <input type="radio" name="paciente" value="{{ $paciente->id }}" x-model="escolha" class="h-6 w-6 accent-[var(--marca-primaria)]">
                        {{ $paciente->nomeParcial() }}
                    </label>
                @endforeach
                <label class="flex min-h-16 cursor-pointer items-center gap-4 rounded-2xl border-2 bg-white px-5 py-3 text-xl font-semibold"
                       :class="escolha === 'novo' ? 'border-primaria' : 'border-destaque'">
                    <input type="radio" name="paciente" value="novo" x-model="escolha" class="h-6 w-6 accent-[var(--marca-primaria)]">
                    Outra pessoa
                </label>
                @error('paciente')<p class="text-lg font-medium text-red-700" role="alert">{{ $message }}</p>@enderror
            </fieldset>
        @else
            <input type="hidden" name="paciente" value="novo">
        @endif

        <div class="space-y-2" x-show="escolha === 'novo'" @if ($pacientes->isNotEmpty()) x-cloak @endif>
            <label for="nome" class="block text-xl font-semibold">Nome completo do paciente</label>
            <p id="nome-ajuda" class="text-base text-texto/80">Quem vai ser atendido na consulta.</p>
            <input id="nome" name="nome" type="text" autocomplete="name" value="{{ old('nome') }}" aria-describedby="nome-ajuda"
                   @error('nome') aria-invalid="true" @enderror
                   class="block w-full rounded-2xl border-2 bg-white px-4 py-4 text-xl focus:outline-none focus:ring-4 focus:ring-primaria/30 {{ $errors->has('nome') ? 'border-red-600' : 'border-gray-300' }}">
            @error('nome')<p class="text-lg font-medium text-red-700" role="alert">{{ $message }}</p>@enderror
        </div>

        <x-publico.botao-principal>Continuar</x-publico.botao-principal>
    </form>
</x-layouts.publico>
