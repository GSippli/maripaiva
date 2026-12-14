@php
    $nomeTipo = fn (?string $tipo) => match ($tipo) {
        \App\Models\Agendamento::class => 'Agendamento',
        \App\Models\Paciente::class => 'Paciente',
        \App\Models\User::class => 'Usuário',
        null => '',
        default => class_basename($tipo),
    };
@endphp
<x-layouts.painel titulo="Auditoria">
    <x-painel.cabecalho titulo="Auditoria" />
    <p class="-mt-3 mb-5 text-texto/80">Quem acessou e alterou dados. Registros com mais de {{ $retencaoDias }} dias são apagados automaticamente.</p>

    <form method="GET" class="mb-5 grid gap-3 rounded-2xl border border-destaque/60 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
        <x-form.campo nome="de" rotulo="De" tipo="date" :valor="$filtros['de'] ?? null" />
        <x-form.campo nome="ate" rotulo="Até" tipo="date" :valor="$filtros['ate'] ?? null" />
        <div class="space-y-1">
            <label for="f-usuario" class="block font-medium">Usuário</label>
            <select id="f-usuario" name="usuario" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                <option value="">Todos</option>
                @foreach ($usuarios as $u)
                    <option value="{{ $u->id }}" @selected(($filtros['usuario'] ?? null) == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="space-y-1">
            <label for="f-acao" class="block font-medium">Ação</label>
            <select id="f-acao" name="acao" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-3">
                <option value="">Todas</option>
                @foreach ($acoes as $a)
                    <option value="{{ $a->value }}" @selected(($filtros['acao'] ?? null) === $a->value)>{{ $a->rotulo() }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end"><x-form.botao class="w-full">Filtrar</x-form.botao></div>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-destaque/60 bg-white">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="bg-destaque/20">
                <tr>
                    <th class="px-3 py-2">Quando</th>
                    <th class="px-3 py-2">Quem</th>
                    <th class="px-3 py-2">Ação</th>
                    <th class="px-3 py-2">Registro</th>
                    <th class="px-3 py-2">Descrição</th>
                    <th class="px-3 py-2">IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($registros as $r)
                    <tr class="border-t border-destaque/40 align-top">
                        <td class="whitespace-nowrap px-3 py-2">{{ \App\Support\DataLocal::local($r->created_at)->format('d/m/Y H:i:s') }}</td>
                        <td class="px-3 py-2">{{ $r->usuario?->name ?? 'Paciente / sistema' }}</td>
                        <td class="px-3 py-2">{{ $r->acao->rotulo() }}</td>
                        <td class="px-3 py-2">
                            @if ($r->auditavel instanceof \App\Models\Agendamento)
                                <a class="underline" href="{{ route('painel.agendamentos.show', $r->auditavel) }}">Agendamento #{{ $r->auditavel_id }}</a>
                            @elseif ($r->auditavel instanceof \App\Models\Paciente && ! $r->auditavel->anonimizado_em)
                                <a class="underline" href="{{ route('painel.pacientes.show', $r->auditavel) }}">Paciente #{{ $r->auditavel_id }}</a>
                            @elseif ($r->auditavel_type)
                                {{ $nomeTipo($r->auditavel_type) }} #{{ $r->auditavel_id }}
                            @endif
                        </td>
                        <td class="px-3 py-2">{{ $r->descricao }}</td>
                        <td class="px-3 py-2 tabular-nums">{{ $r->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-texto/80">Nenhum registro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $registros->links() }}</div>
</x-layouts.painel>
