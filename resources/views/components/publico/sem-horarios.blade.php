<div class="rounded-2xl border border-destaque bg-white p-5 text-lg">
    <p class="font-semibold">No momento não há horários disponíveis para agendamento pela internet.</p>
    @if ($tenant->configuracao('whatsapp_contato'))
        <p class="mt-2">Fale com o consultório pelo WhatsApp: <strong>{{ $tenant->configuracao('whatsapp_contato') }}</strong></p>
    @elseif ($tenant->configuracao('telefone_contato'))
        <p class="mt-2">Ligue para o consultório: <strong>{{ $tenant->configuracao('telefone_contato') }}</strong></p>
    @endif
</div>
