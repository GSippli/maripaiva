@props(['local' => null, 'tipo' => null, 'inicio' => null])
{{-- Resumo do que já foi escolhido. --}}
<dl class="mb-6 space-y-1 rounded-2xl bg-destaque/25 p-4 text-lg">
    @if ($tipo)
        <div class="flex gap-2"><dt class="sr-only">Consulta</dt><dd class="font-semibold">{{ $tipo->nome }}</dd></div>
    @endif
    @if ($inicio)
        <div class="flex gap-2"><dt class="sr-only">Data e horário</dt>
            <dd>{{ ucfirst(\App\Support\DataLocal::porExtenso($inicio)) }}, às <strong>{{ \App\Support\DataLocal::local($inicio)->format('H:i') }}</strong></dd></div>
    @endif
    @if ($local)
        <div class="flex gap-2"><dt class="sr-only">Local</dt><dd>{{ $local->nome }}@if ($local->endereco) — {{ $local->endereco }}@endif</dd></div>
    @endif
</dl>
