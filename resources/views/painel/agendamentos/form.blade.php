@php
    $editando = (bool) $agendamento;
    $estado = [
        'telefone' => old('telefone', $paciente ? \App\Support\Telefone::formatar($paciente->telefone) : ''),
        'pacienteId' => (string) old('paciente_id', $paciente?->id ?? ''),
        'pacientes' => $paciente ? [['id' => $paciente->id, 'nome' => $paciente->nome]] : [],
        'tipo' => (string) old('tipo_consulta_id', $agendamento?->tipo_consulta_id ?? $tipos->firstWhere('ativo', true)?->id ?? ''),
        'local' => (string) old('local_id', $agendamento?->local_id ?? $locais->firstWhere('ativo', true)?->id ?? ''),
        'data' => old('data', $data),
        'hora' => old('hora', $hora),
        'horarios' => [],
        'carregandoHorarios' => false,
        'urlPacientes' => route('painel.agendamentos.pacientes'),
        'urlHorarios' => route('painel.agendamentos.horarios'),
        'ignorar' => $agendamento?->id,
    ];
@endphp
<x-layouts.painel :titulo="$editando ? 'Alterar agendamento' : 'Novo agendamento'">
    <x-painel.cabecalho :titulo="$editando ? 'Alterar agendamento' : 'Novo agendamento'"
                        :voltar="$editando ? route('painel.agendamentos.show', $agendamento) : route('painel.inicio')" />

    <form method="POST" action="{{ $editando ? route('painel.agendamentos.update', $agendamento) : route('painel.agendamentos.store') }}"
          class="max-w-2xl space-y-6"
          x-data="formAgendamento(@js($estado))" x-init="iniciar()">
        @csrf
        @if ($editando) @method('PUT') @endif

        {{-- Paciente --}}
        <fieldset class="space-y-4 rounded-2xl border border-destaque/60 bg-white p-5">
            <legend class="px-1 font-titulo text-lg font-semibold">Paciente</legend>

            @if ($editando)
                <p class="text-lg font-semibold">{{ $paciente->nome }}</p>
                <p>{{ \App\Support\Telefone::formatar($paciente->telefone) }}</p>
            @else
                <div class="space-y-1">
                    <label for="campo-telefone" class="block font-medium">Telefone (WhatsApp)</label>
                    <input id="campo-telefone" name="telefone" type="tel" inputmode="tel" autocomplete="off" required
                           x-model="telefone" x-on:input.debounce.500ms="buscarPacientes()"
                           placeholder="(21) 98765-4321"
                           class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3 focus:outline-none focus:ring-4 focus:ring-primaria/30">
                    @error('telefone')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>

                <div class="space-y-2" x-show="pacientes.length" x-cloak>
                    <p class="font-medium">Pacientes com este telefone</p>
                    <template x-for="p in pacientes" :key="p.id">
                        <label class="flex min-h-12 items-center gap-3 rounded-lg border border-gray-300 px-3">
                            <input type="radio" name="paciente_id" :value="p.id" x-model="pacienteId" class="h-5 w-5">
                            <span x-text="p.nome"></span>
                        </label>
                    </template>
                    <label class="flex min-h-12 items-center gap-3 rounded-lg border border-gray-300 px-3">
                        <input type="radio" name="paciente_id" value="" x-model="pacienteId" class="h-5 w-5">
                        <span>Outra pessoa (novo paciente)</span>
                    </label>
                    @error('paciente_id')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>

                <div x-show="pacienteId === ''">
                    <x-form.campo nome="nome" rotulo="Nome completo do paciente" autocomplete="off" />
                </div>

                <label class="flex items-start gap-3">
                    <input type="checkbox" name="consentiu_whatsapp" value="1" @checked(old('consentiu_whatsapp')) class="mt-1 h-5 w-5">
                    <span>O paciente autorizou receber confirmação e lembrete pelo WhatsApp.
                        <span class="block text-sm text-texto/75">Marque apenas se ele(a) concordou. Fica registrado com data e hora.</span></span>
                </label>
            @endif
        </fieldset>

        {{-- Consulta --}}
        <fieldset class="space-y-4 rounded-2xl border border-destaque/60 bg-white p-5">
            <legend class="px-1 font-titulo text-lg font-semibold">Consulta</legend>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-1">
                    <label for="campo-tipo" class="block font-medium">Tipo de consulta</label>
                    <select id="campo-tipo" name="tipo_consulta_id" x-model="tipo" x-on:change="buscarHorarios()" required
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                        @foreach ($tipos as $t)
                            <option value="{{ $t->id }}">{{ $t->nome }} ({{ $t->duracaoFormatada() }}){{ $t->ativo ? '' : ' — inativo' }}</option>
                        @endforeach
                    </select>
                    @error('tipo_consulta_id')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-1">
                    <label for="campo-local" class="block font-medium">Local</label>
                    <select id="campo-local" name="local_id" x-model="local" x-on:change="buscarHorarios()" required
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                        @foreach ($locais as $l)
                            <option value="{{ $l->id }}">{{ $l->nome }}{{ $l->ativo ? '' : ' — inativo' }}</option>
                        @endforeach
                    </select>
                    @error('local_id')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-1">
                    <label for="campo-data" class="block font-medium">Data</label>
                    <input id="campo-data" type="date" name="data" x-model="data" x-on:change="buscarHorarios()" required
                           class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                    @error('data')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-1">
                    <label for="campo-hora" class="block font-medium">Hora</label>
                    <input id="campo-hora" type="time" name="hora" x-model="hora" required step="300"
                           class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                </div>
            </div>

            @error('hora')
                <div class="rounded-lg border border-red-300 bg-red-50 p-3 font-medium text-red-800" role="alert">{{ $message }}</div>
            @enderror

            <div aria-live="polite">
                <p class="mb-2 font-medium">Horários livres neste dia</p>
                <p x-show="carregandoHorarios" class="text-texto/75">Carregando…</p>
                <p x-show="!carregandoHorarios && !horarios.length" class="text-texto/75">Nenhum horário livre (você ainda pode digitar a hora e marcar “encaixar”).</p>
                <div class="flex flex-wrap gap-2" x-show="!carregandoHorarios && horarios.length">
                    <template x-for="h in horarios" :key="h">
                        <button type="button" x-on:click="hora = h" x-text="h"
                                :class="hora === h ? 'bg-primaria text-sobre-primaria border-primaria' : 'bg-white hover:bg-gray-50 border-gray-300'"
                                class="min-h-11 min-w-16 rounded-lg border px-3 font-semibold tabular-nums"></button>
                    </template>
                </div>
            </div>

            <label class="flex items-start gap-3">
                <input type="checkbox" name="encaixe" value="1" @checked(old('encaixe')) class="mt-1 h-5 w-5">
                <span>Encaixar mesmo assim
                    <span class="block text-sm text-texto/75">Permite marcar em horário ocupado, bloqueado ou fora do expediente.</span></span>
            </label>

            <div class="space-y-1">
                <label for="campo-observacao" class="block font-medium">Observação interna (opcional)</label>
                <textarea id="campo-observacao" name="observacao" rows="2" maxlength="500"
                          class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">{{ old('observacao', $agendamento?->observacao) }}</textarea>
                <p class="text-sm text-texto/75">Somente informações administrativas. Não registre dados clínicos.</p>
                @error('observacao')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
            </div>
        </fieldset>

        <div class="flex flex-wrap gap-3">
            <x-form.botao>{{ $editando ? 'Salvar alterações' : 'Agendar' }}</x-form.botao>
            <x-painel.link-botao variante="secundario" :href="$editando ? route('painel.agendamentos.show', $agendamento) : route('painel.inicio')">Cancelar</x-painel.link-botao>
        </div>
    </form>
</x-layouts.painel>
