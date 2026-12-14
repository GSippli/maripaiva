<x-layouts.painel titulo="Paciente">
    <x-painel.cabecalho :titulo="$paciente->nome" :voltar="route('painel.pacientes.index')">
        <x-painel.link-botao :href="route('painel.agendamentos.create', ['paciente' => $paciente->id])">Nova consulta</x-painel.link-botao>
    </x-painel.cabecalho>

    <div class="grid gap-6 lg:grid-cols-[3fr_2fr]">
        <div class="space-y-6">
            <form method="POST" action="{{ route('painel.pacientes.update', $paciente) }}" class="space-y-4 rounded-2xl border border-destaque/60 bg-white p-5">
                @csrf @method('PUT')
                <h2 class="font-titulo text-lg font-semibold">Cadastro</h2>
                <p class="text-sm text-texto/80">Dados mínimos (LGPD): apenas nome e telefone. Corrija aqui se o paciente pedir.</p>
                <x-form.campo nome="nome" rotulo="Nome" :valor="$paciente->nome" required />
                <x-form.campo nome="telefone" rotulo="Telefone (WhatsApp)" tipo="tel" :valor="\App\Support\Telefone::formatar($paciente->telefone)" required />
                <x-form.botao variante="secundario">Salvar correção</x-form.botao>
            </form>

            <section class="rounded-2xl border border-destaque/60 bg-white p-5">
                <h2 class="mb-3 font-titulo text-lg font-semibold">Consultas</h2>
                @forelse ($paciente->agendamentos as $a)
                    <a href="{{ route('painel.agendamentos.show', $a) }}" class="flex flex-wrap items-center justify-between gap-2 rounded-lg px-2 py-2 hover:bg-destaque/20">
                        <span>{{ \App\Support\DataLocal::local($a->inicio)->format('d/m/Y H:i') }} · {{ $a->tipoConsulta->nome }} · {{ $a->local->nome }}</span>
                        <x-painel.status :status="$a->status" />
                    </a>
                @empty
                    <p class="text-texto/75">Nenhuma consulta.</p>
                @endforelse
            </section>
        </div>

        <div class="space-y-6">
            <section class="rounded-2xl border border-destaque/60 bg-white p-5">
                <h2 class="mb-3 font-titulo text-lg font-semibold">Consentimentos</h2>
                <p class="mb-3">WhatsApp: <strong>{{ $consentiuWhatsapp ? 'autorizado' : 'não autorizado' }}</strong></p>
                <ul class="mb-4 space-y-1 text-sm">
                    @forelse ($paciente->aceites->sortByDesc('aceito_em') as $c)
                        <li>{{ \App\Support\DataLocal::local($c->aceito_em)->format('d/m/Y H:i') }} — termo v{{ $c->termo?->versao }},
                            WhatsApp {{ $c->consentiu_whatsapp ? 'sim' : 'não' }}@if ($c->ip), IP {{ $c->ip }}@endif</li>
                    @empty
                        <li class="text-texto/75">Nenhum aceite registrado (cadastrado pela equipe).</li>
                    @endforelse
                </ul>
                @if ($consentiuWhatsapp)
                    <form method="POST" action="{{ route('painel.pacientes.revogar-whatsapp', $paciente) }}">
                        @csrf
                        <x-form.botao variante="secundario">Parar de enviar WhatsApp</x-form.botao>
                    </form>
                @endif
            </section>

            <section class="rounded-2xl border border-destaque/60 bg-white p-5">
                <h2 class="mb-1 font-titulo text-lg font-semibold">Exportar dados</h2>
                <p class="mb-3 text-sm text-texto/80">Arquivo com tudo que guardamos sobre o paciente, para entregar a ele(a) quando pedir.</p>
                <x-painel.link-botao variante="secundario" :href="route('painel.pacientes.exportar', $paciente)">Baixar dados (JSON)</x-painel.link-botao>
            </section>

            <section class="rounded-2xl border border-red-200 bg-white p-5">
                <h2 class="mb-1 font-titulo text-lg font-semibold">Excluir dados do paciente</h2>
                <p class="mb-3 text-sm text-texto/80">
                    Apaga nome, telefone, observações e links. Consultas futuras são canceladas.
                    O histórico da agenda fica, sem identificar a pessoa. Não pode ser desfeito.
                </p>
                <form method="POST" action="{{ route('painel.pacientes.anonimizar', $paciente) }}" class="space-y-3">
                    @csrf @method('DELETE')
                    <x-form.campo nome="confirmacao" rotulo="Digite EXCLUIR para confirmar" autocomplete="off" />
                    <x-form.botao variante="perigo">Excluir dados</x-form.botao>
                </form>
            </section>
        </div>
    </div>
</x-layouts.painel>
