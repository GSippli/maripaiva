<x-layouts.publico titulo="Seu WhatsApp">
    <x-publico.passo titulo="Qual é o seu WhatsApp?"
                     :voltar="route('agendar.horario', ['local' => $local->id, 'tipo' => $tipo->id, 'data' => $inicio->format('Y-m-d')])" />

    <x-publico.resumo :local="$local" :tipo="$tipo" :inicio="$inicio" />

    <form method="POST" action="{{ route('agendar.telefone.salvar') }}" class="space-y-6" novalidate>
        @csrf
        <input type="hidden" name="local" value="{{ $local->id }}">
        <input type="hidden" name="tipo" value="{{ $tipo->id }}">
        <input type="hidden" name="inicio" value="{{ $inicio->format('Y-m-d\TH:i') }}">

        {{-- Armadilha para robôs: invisível para pessoas. --}}
        <div class="hidden" aria-hidden="true">
            <label>Não preencha <input type="text" name="site" tabindex="-1" autocomplete="off"></label>
        </div>

        <div class="space-y-2">
            <label for="telefone" class="block text-xl font-semibold">Telefone com DDD</label>
            <p id="telefone-ajuda" class="text-base text-texto/80">Pode ser o seu ou o de quem cuida do paciente. Exemplo: (21) 99999-0000</p>
            <input id="telefone" name="telefone" type="tel" inputmode="tel" autocomplete="tel" required
                   value="{{ old('telefone', $telefone) }}" aria-describedby="telefone-ajuda"
                   @error('telefone') aria-invalid="true" @enderror
                   class="block w-full rounded-2xl border-2 bg-white px-4 py-4 text-2xl tracking-wide focus:outline-none focus:ring-4 focus:ring-primaria/30 {{ $errors->has('telefone') ? 'border-red-600' : 'border-gray-300' }}">
            @error('telefone')<p class="text-lg font-medium text-red-700" role="alert">{{ $message }}</p>@enderror
        </div>

        <x-publico.botao-principal>Continuar</x-publico.botao-principal>
    </form>
</x-layouts.publico>
