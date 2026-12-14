<?php

namespace App\Services\Notificacoes;

use App\Enums\StatusAgendamento;
use App\Enums\StatusNotificacao;
use App\Enums\TipoNotificacao;
use App\Jobs\EnviarNotificacao;
use App\Models\Agendamento;
use App\Models\Notificacao;
use App\Services\WhatsApp\CanalWhatsApp;
use App\Services\WhatsApp\FalhaNoEnvio;
use App\Services\WhatsApp\MensagemModelo;
use App\Support\DataLocal;
use App\Tenancy\TenantAtual;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Decide quais mensagens enviar ao paciente e as envia pela fila.
 *
 * Regras:
 * - só para quem consentiu receber WhatsApp (último aceite registrado);
 * - cada mensagem é única por (agendamento, tipo, horário da consulta): rodar de novo não duplica;
 * - no momento do envio tudo é conferido outra vez (cancelada? remarcada? consentimento?).
 */
class NotificadorAgendamento
{
    public function __construct(private CanalWhatsApp $canal, private TenantAtual $tenantAtual) {}

    public function agendarConfirmacao(Agendamento $agendamento): ?Notificacao
    {
        return $this->agendar($agendamento, TipoNotificacao::Confirmacao);
    }

    public function agendarLembrete(Agendamento $agendamento): ?Notificacao
    {
        // Confirmação enviada hoje para este mesmo horário já faz o papel do lembrete.
        $confirmouHoje = $agendamento->notificacoes()
            ->where('tipo', TipoNotificacao::Confirmacao)
            ->where('referencia', $this->referencia($agendamento))
            ->where('created_at', '>=', DataLocal::hoje()->utc())
            ->exists();

        return $confirmouHoje ? null : $this->agendar($agendamento, TipoNotificacao::Lembrete);
    }

    /**
     * Executado pelo job (fila). Lança FalhaNoEnvio temporária para a fila tentar de novo.
     */
    public function enviar(Notificacao $notificacao): void
    {
        if ($notificacao->status !== StatusNotificacao::Pendente) {
            return;
        }

        $agendamento = $notificacao->agendamento()->with(['paciente', 'local', 'tenant.dominios'])->first();

        $motivo = match (true) {
            ! $agendamento => 'Agendamento não encontrado.',
            ! in_array($agendamento->status, [StatusAgendamento::Agendado, StatusAgendamento::Confirmado], true) => 'Consulta '.$agendamento->status->rotulo().'.',
            $agendamento->inicio->isPast() => 'A consulta já passou.',
            $notificacao->referencia !== $this->referencia($agendamento) => 'A consulta foi remarcada.',
            ! $this->ativo() => 'WhatsApp desativado para este cliente.',
            ! $agendamento->paciente->telefone || $agendamento->paciente->anonimizado_em => 'Paciente sem telefone.',
            ! $agendamento->paciente->consentiuWhatsapp() => 'Paciente não autorizou WhatsApp.',
            default => null,
        };

        if ($motivo) {
            $notificacao->update(['status' => StatusNotificacao::Ignorado, 'erro' => $motivo]);

            return;
        }

        $notificacao->increment('tentativas');

        try {
            $id = $this->canal->enviarModelo($this->mensagem($agendamento, $notificacao->tipo));
        } catch (FalhaNoEnvio $e) {
            $notificacao->update([
                'erro' => mb_substr($e->getMessage(), 0, 500),
                'status' => $e->definitiva ? StatusNotificacao::Falhou : StatusNotificacao::Pendente,
            ]);

            if (! $e->definitiva) {
                throw $e;
            }

            return;
        }

        $notificacao->update([
            'status' => $this->canal->simulado() ? StatusNotificacao::Simulado : StatusNotificacao::Enviado,
            'mensagem_id' => $id,
            'enviado_em' => now(),
            'erro' => null,
        ]);
    }

    public function mensagem(Agendamento $agendamento, TipoNotificacao $tipo): MensagemModelo
    {
        $tenant = $this->tenantAtual->obterOuFalhar();
        $inicio = DataLocal::local($agendamento->inicio);
        $local = $agendamento->local;

        $valores = [
            'nome' => explode(' ', trim($agendamento->paciente->nome))[0],
            'medico' => $tenant->nome,
            'data' => DataLocal::porExtenso($agendamento->inicio),
            'hora' => $inicio->format('H:i'),
            'local' => $local->endereco ? $local->nome.' ('.$local->endereco.')' : $local->nome,
            'link' => $agendamento->linkDoPaciente() ?? 'https://'.$tenant->dominioPrincipal(),
        ];

        $chave = $tipo === TipoNotificacao::Confirmacao ? 'confirmacao' : 'lembrete';
        $texto = strtr((string) $tenant->configuracao("whatsapp.texto_{$chave}"),
            collect($valores)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => $v])->all());

        return new MensagemModelo(
            telefone: $agendamento->paciente->telefone,
            modelo: (string) $tenant->configuracao("whatsapp.modelo_{$chave}"),
            idioma: (string) $tenant->configuracao('whatsapp.idioma', 'pt_BR'),
            parametros: array_values($valores),
            texto: $texto,
            phoneNumberId: $tenant->configuracao('whatsapp.phone_number_id'),
        );
    }

    private function agendar(Agendamento $agendamento, TipoNotificacao $tipo): ?Notificacao
    {
        if (! $this->ativo()
            || ! in_array($agendamento->status, [StatusAgendamento::Agendado, StatusAgendamento::Confirmado], true)
            || ! $agendamento->paciente?->telefone
            || ! $agendamento->paciente->consentiuWhatsapp()) {
            return null;
        }

        try {
            $notificacao = Notificacao::firstOrCreate([
                'agendamento_id' => $agendamento->id,
                'tipo' => $tipo,
                'referencia' => $this->referencia($agendamento),
            ], ['status' => StatusNotificacao::Pendente]);
        } catch (UniqueConstraintViolationException) {
            return null; // outra execução criou ao mesmo tempo
        }

        if ($notificacao->wasRecentlyCreated) {
            EnviarNotificacao::dispatch($notificacao->tenant_id, $notificacao->id)->afterCommit();
        }

        return $notificacao;
    }

    private function referencia(Agendamento $agendamento): string
    {
        return $agendamento->inicio->utc()->format('Y-m-d\TH:i\Z');
    }

    private function ativo(): bool
    {
        return (bool) $this->tenantAtual->obterOuFalhar()->configuracao('whatsapp.ativo', true);
    }
}
