<x-layouts.painel :titulo="'Horários · '.$local->nome">
    <x-painel.cabecalho :titulo="'Horários de atendimento · '.$local->nome" :voltar="route('painel.configuracoes.locais.index')" />

    @php($dias = \App\Models\HorarioAtendimento::DIAS)
    @php($faixasIniciais = old('faixas', $faixas->all()))

    <form method="POST" action="{{ route('painel.configuracoes.horarios.update', $local) }}"
          class="max-w-3xl space-y-4 rounded-2xl border border-destaque/60 bg-white p-6"
          x-data="{ faixas: @js(array_values($faixasIniciais)) }">
        @csrf @method('PUT')

        <p class="text-texto/85">
            Informe as faixas em que há atendimento neste local. Para um intervalo de almoço, crie duas faixas no mesmo dia
            (ex.: 08:00–12:00 e 14:00–18:00). Use o horário local do consultório.
        </p>

        @error('faixas')<p class="rounded-lg bg-red-50 p-3 font-medium text-red-800" role="alert">{{ $message }}</p>@enderror
        @if ($errors->any() && ! $errors->has('faixas'))
            <p class="rounded-lg bg-red-50 p-3 font-medium text-red-800" role="alert">Verifique os horários: {{ $errors->first() }}</p>
        @endif

        <template x-if="faixas.length === 0">
            <p class="rounded-lg border border-dashed border-gray-300 p-4 text-center">Nenhuma faixa. Pacientes não conseguirão marcar neste local.</p>
        </template>

        <template x-for="(faixa, i) in faixas" :key="i">
            <div class="grid grid-cols-2 items-end gap-3 rounded-xl bg-fundo p-3 sm:grid-cols-[2fr_1fr_1fr_auto]">
                <label class="col-span-2 block sm:col-span-1">
                    <span class="block text-sm font-medium">Dia</span>
                    <select :name="`faixas[${i}][dia_semana]`" x-model.number="faixa.dia_semana"
                            class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                        @foreach ($dias as $numero => $nome)
                            <option value="{{ $numero }}">{{ $nome }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="block text-sm font-medium">Início</span>
                    <input type="time" step="300" :name="`faixas[${i}][inicio]`" x-model="faixa.inicio" required
                           class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                </label>
                <label class="block">
                    <span class="block text-sm font-medium">Fim</span>
                    <input type="time" step="300" :name="`faixas[${i}][fim]`" x-model="faixa.fim" required
                           class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                </label>
                <button type="button" @click="faixas.splice(i, 1)"
                        class="col-span-2 min-h-11 rounded-lg border border-gray-300 bg-white px-3 text-red-700 hover:bg-red-50 sm:col-span-1">
                    Remover
                </button>
            </div>
        </template>

        <div class="flex flex-wrap gap-3">
            <x-form.botao type="button" variante="secundario"
                          x-on:click="faixas.push({ dia_semana: faixas.length ? faixas[faixas.length - 1].dia_semana : 1, inicio: '08:00', fim: '12:00' })">
                Adicionar faixa
            </x-form.botao>
            <x-form.botao>Salvar horários</x-form.botao>
        </div>
    </form>
</x-layouts.painel>
