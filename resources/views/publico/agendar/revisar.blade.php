<x-layouts.publico titulo="Confirmar agendamento">
    <x-publico.passo titulo="Confira e confirme" :voltar="route('agendar.paciente')" />

    <x-publico.resumo :local="$local" :tipo="$tipo" :inicio="$inicio" />

    <dl class="mb-6 space-y-1 text-lg">
        <div><dt class="inline text-texto/80">Paciente:</dt> <dd class="inline font-semibold">{{ $nome }}</dd></div>
        <div><dt class="inline text-texto/80">WhatsApp:</dt> <dd class="inline font-semibold">{{ $telefone }}</dd></div>
    </dl>

    <form method="POST" action="{{ route('agendar.confirmar') }}" class="space-y-6" novalidate>
        @csrf

        <details class="rounded-2xl border border-destaque bg-white p-4">
            <summary class="cursor-pointer text-lg font-semibold text-primaria-escura">Ler o termo de privacidade</summary>
            <div class="prose-termo mt-3 space-y-3 text-base">{!! $termo->html() !!}</div>
        </details>

        <div class="space-y-4">
            <label class="flex cursor-pointer items-start gap-4 rounded-2xl border-2 bg-white p-4 text-lg {{ $errors->has('aceite_privacidade') ? 'border-red-600' : 'border-destaque' }}">
                <input type="checkbox" name="aceite_privacidade" value="1" @checked(old('aceite_privacidade'))
                       class="mt-1 h-7 w-7 shrink-0 accent-[var(--marca-primaria)]" required>
                <span>Li e aceito o <strong>termo de privacidade</strong>. <span class="text-base text-texto/80">(obrigatório)</span></span>
            </label>
            @error('aceite_privacidade')<p class="text-lg font-medium text-red-700" role="alert">{{ $message }}</p>@enderror

            <label class="flex cursor-pointer items-start gap-4 rounded-2xl border-2 border-destaque bg-white p-4 text-lg">
                <input type="checkbox" name="aceite_whatsapp" value="1" @checked(old('aceite_whatsapp'))
                       class="mt-1 h-7 w-7 shrink-0 accent-[var(--marca-primaria)]">
                <span>Autorizo receber a <strong>confirmação</strong> e o <strong>lembrete</strong> da consulta pelo WhatsApp.
                    <span class="block text-base text-texto/80">(opcional — você pode retirar a autorização quando quiser)</span></span>
            </label>
        </div>

        <x-publico.botao-principal>Confirmar agendamento</x-publico.botao-principal>
    </form>
</x-layouts.publico>
