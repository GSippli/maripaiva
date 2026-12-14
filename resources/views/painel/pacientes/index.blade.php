<x-layouts.painel titulo="Pacientes">
    <x-painel.cabecalho titulo="Pacientes" />

    <form method="GET" class="mb-5 flex max-w-xl gap-2" role="search">
        <label for="busca" class="sr-only">Buscar por nome ou telefone</label>
        <input id="busca" type="search" name="busca" value="{{ $busca }}" placeholder="Nome ou telefone"
               class="min-h-12 flex-1 rounded-xl border border-gray-300 bg-white px-3">
        <x-form.botao>Buscar</x-form.botao>
    </form>

    <div class="overflow-hidden rounded-2xl border border-destaque/60 bg-white">
        @forelse ($pacientes as $p)
            <a href="{{ route('painel.pacientes.show', $p) }}" class="flex flex-wrap items-center justify-between gap-2 border-b border-destaque/40 px-4 py-3 last:border-0 hover:bg-destaque/20">
                <span class="font-semibold">{{ $p->nome }}</span>
                <span class="text-texto/80">{{ \App\Support\Telefone::formatar($p->telefone) }} · {{ $p->agendamentos_count }} {{ $p->agendamentos_count === 1 ? 'consulta' : 'consultas' }}</span>
            </a>
        @empty
            <p class="p-6 text-center text-texto/80">Nenhum paciente encontrado.</p>
        @endforelse
    </div>

    <div class="mt-4">{{ $pacientes->links() }}</div>
</x-layouts.painel>
