@php
    use App\Enums\StatusAgendamento;
    $ini = \App\Support\DataLocal::local($agendamento->inicio);
    $fim = \App\Support\DataLocal::local($agendamento->fim);
    $cancelado = $agendamento->status === StatusAgendamento::Cancelado;
    $link = $cancelado ? null : $agendamento->linkDoPaciente();
@endphp
<x-layouts.painel titulo="Agendamento">
    <x-painel.cabecalho :titulo="$agendamento->paciente->nome"
                        :voltar="route('painel.inicio', ['visao' => 'dia', 'data' => $ini->format('Y-m-d')])">
        @unless ($cancelado)
            <x-painel.link-botao variante="secundario" :href="route('painel.agendamentos.edit', $agendamento)">Alterar / remarcar</x-painel.link-botao>
        @endunless
        <x-painel.link-botao variante="secundario" :href="route('painel.agendamentos.create', ['paciente' => $agendamento->paciente_id])">Nova consulta para este paciente</x-painel.link-botao>
    </x-painel.cabecalho>

    <div class="grid gap-6 lg:grid-cols-[3fr_2fr]">
        <div class="space-y-6">
            <section class="rounded-2xl border border-destaque/60 bg-white p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xl font-semibold">{{ ucfirst(\App\Support\DataLocal::porExtenso($agendamento->inicio)) }}</p>
                        <p class="text-lg">{{ $ini->format('H:i') }} às {{ $fim->format('H:i') }}</p>
                    </div>
                    <x-painel.status :status="$agendamento->status" class="text-base" />
                </div>
                <dl class="mt-4 grid gap-x-6 gap-y-2 sm:grid-cols-[auto_1fr]">
                    <dt class="font-medium text-texto/75">Tipo</dt><dd>{{ $agendamento->tipoConsulta->nome }}</dd>
                    <dt class="font-medium text-texto/75">Local</dt><dd>{{ $agendamento->local->nome }}</dd>
                    <dt class="font-medium text-texto/75">Telefone</dt>
                    <dd>{{ \App\Support\Telefone::formatar($agendamento->paciente->telefone) }}
                        <span class="text-sm text-texto/75">· WhatsApp: {{ $consentiuWhatsapp ? 'autorizado' : 'não autorizado' }}</span></dd>
                    <dt class="font-medium text-texto/75">Origem</dt><dd>{{ $agendamento->origem === \App\Enums\OrigemAgendamento::Online ? 'Agendado online pelo paciente' : 'Agendado pela equipe' }}</dd>
                    @if ($agendamento->observacao)
                        <dt class="font-medium text-texto/75">Observação</dt><dd class="whitespace-pre-line">{{ $agendamento->observacao }}</dd>
                    @endif
                    @if ($cancelado)
                        <dt class="font-medium text-texto/75">Cancelado</dt>
                        <dd>{{ \App\Support\DataLocal::local($agendamento->cancelado_em)?->format('d/m/Y H:i') }} {{ $agendamento->cancelado_por === 'paciente' ? 'pelo paciente' : 'pela equipe' }}</dd>
                    @endif
                </dl>
            </section>

            @unless ($cancelado)
                <section class="rounded-2xl border border-destaque/60 bg-white p-5">
                    <h2 class="mb-3 font-titulo text-lg font-semibold">Status</h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach ([StatusAgendamento::Agendado, StatusAgendamento::Confirmado, StatusAgendamento::Compareceu, StatusAgendamento::Faltou] as $s)
                            <form method="POST" action="{{ route('painel.agendamentos.status', $agendamento) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $s->value }}">
                                <button @disabled($agendamento->status === $s) @class([
                                    'min-h-12 rounded-xl border px-4 font-semibold',
                                    'border-primaria bg-primaria text-sobre-primaria' => $agendamento->status === $s,
                                    'border-gray-300 bg-white hover:bg-gray-50' => $agendamento->status !== $s,
                                ])>{{ $s->rotulo() }}</button>
                            </form>
                        @endforeach
                    </div>
                </section>

                @if ($link)
                    <section class="rounded-2xl border border-destaque/60 bg-white p-5" x-data="{ copiado: false }">
                        <h2 class="mb-1 font-titulo text-lg font-semibold">Link do paciente</h2>
                        <p class="mb-3 text-sm text-texto/80">Com este link o paciente vê, cancela ou remarca a consulta. Envie só para o próprio paciente.</p>
                        <div class="flex flex-wrap gap-2">
                            <input type="text" readonly value="{{ $link }}" aria-label="Link do paciente" class="min-h-11 flex-1 rounded-lg border border-gray-300 bg-gray-50 px-3 text-sm">
                            <button type="button" class="min-h-11 rounded-xl border border-gray-300 bg-white px-4 font-semibold hover:bg-gray-50"
                                    x-on:click="navigator.clipboard.writeText(@js($link)); copiado = true; setTimeout(() => copiado = false, 2500)">
                                <span x-text="copiado ? 'Copiado!' : 'Copiar'">Copiar</span>
                            </button>
                        </div>
                    </section>
                @endif

                <section class="rounded-2xl border border-red-200 bg-white p-5">
                    <h2 class="mb-3 font-titulo text-lg font-semibold">Cancelar consulta</h2>
                    <form method="POST" action="{{ route('painel.agendamentos.cancelar', $agendamento) }}" class="space-y-3"
                          onsubmit="return confirm('Cancelar esta consulta? O horário ficará livre.')">
                        @csrf
                        <x-form.campo nome="motivo" rotulo="Motivo (opcional)" />
                        <x-form.botao variante="perigo">Cancelar consulta</x-form.botao>
                    </form>
                </section>
            @endunless
        </div>

        <div class="space-y-6">
            <section class="rounded-2xl border border-destaque/60 bg-white p-5">
                <h2 class="mb-3 font-titulo text-lg font-semibold">Outras consultas do paciente</h2>
                @forelse ($outros as $o)
                    <a href="{{ route('painel.agendamentos.show', $o) }}" class="flex items-center justify-between gap-2 rounded-lg px-2 py-2 hover:bg-destaque/20">
                        <span>{{ \App\Support\DataLocal::local($o->inicio)->format('d/m/Y H:i') }} · {{ $o->tipoConsulta->nome }}</span>
                        <x-painel.status :status="$o->status" />
                    </a>
                @empty
                    <p class="text-texto/75">Nenhuma.</p>
                @endforelse
            </section>

            <section class="rounded-2xl border border-destaque/60 bg-white p-5">
                <h2 class="mb-3 font-titulo text-lg font-semibold">Mensagens de WhatsApp</h2>
                @forelse ($notificacoes as $n)
                    <div class="mb-2 text-sm">
                        <p><span class="font-medium">{{ $n->tipo->rotulo() }}</span> — {{ $n->status->rotulo() }}</p>
                        <p class="text-texto/75">
                            {{ \App\Support\DataLocal::local($n->enviado_em ?? $n->created_at)->format('d/m/Y H:i') }}
                            @if ($n->erro) · {{ $n->erro }} @endif
                        </p>
                    </div>
                @empty
                    <p class="text-sm text-texto/75">{{ $consentiuWhatsapp ? 'Nenhuma mensagem ainda.' : 'O paciente não autorizou mensagens pelo WhatsApp.' }}</p>
                @endforelse
            </section>

            @if ($historico !== null)
                <section class="rounded-2xl border border-destaque/60 bg-white p-5">
                    <h2 class="mb-3 font-titulo text-lg font-semibold">Histórico</h2>
                    <ol class="space-y-2 text-sm">
                        @forelse ($historico as $h)
                            <li>
                                <span class="font-medium">{{ \App\Support\DataLocal::local($h->created_at)->format('d/m/Y H:i') }}</span>
                                — {{ $h->descricao ?? $h->acao->value }}
                                <span class="text-texto/75">({{ $h->usuario?->name ?? 'paciente / sistema' }})</span>
                            </li>
                        @empty
                            <li class="text-texto/75">Sem registros.</li>
                        @endforelse
                    </ol>
                </section>
            @endif
        </div>
    </div>
</x-layouts.painel>
