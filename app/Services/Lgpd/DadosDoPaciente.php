<?php

namespace App\Services\Lgpd;

use App\Enums\AcaoAuditoria;
use App\Enums\StatusAgendamento;
use App\Models\AceitePrivacidade;
use App\Models\Agendamento;
use App\Models\Paciente;
use App\Models\TermoPrivacidade;
use App\Services\Auditoria;
use App\Support\DataLocal;
use App\Support\Telefone;
use App\Tenancy\TenantAtual;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

/**
 * Direitos do titular (LGPD, art. 18): acesso/portabilidade, correção, revogação de
 * consentimento e eliminação (anonimização).
 */
class DadosDoPaciente
{
    public const NOME_ANONIMO = 'Paciente removido';

    public function __construct(private Auditoria $auditoria) {}

    /**
     * Todos os dados guardados sobre o paciente, em formato legível e portável (JSON).
     */
    public function exportar(Paciente $paciente): array
    {
        $paciente->load(['agendamentos.tipoConsulta', 'agendamentos.local', 'agendamentos.notificacoes', 'aceites.termo']);

        $dados = [
            'gerado_em' => now()->toIso8601String(),
            'controlador' => app(TenantAtual::class)->obterOuFalhar()->nome,
            'paciente' => [
                'nome' => $paciente->nome,
                'telefone' => Telefone::formatar($paciente->telefone),
                'cadastrado_em' => $paciente->created_at?->toIso8601String(),
            ],
            'agendamentos' => $paciente->agendamentos->sortBy('inicio')->values()->map(fn (Agendamento $a) => [
                'data_hora' => DataLocal::local($a->inicio)->format('Y-m-d H:i'),
                'tipo' => $a->tipoConsulta->nome,
                'local' => $a->local->nome,
                'status' => $a->status->rotulo(),
                'origem' => $a->origem->value,
                'observacao' => $a->observacao,
                'mensagens_whatsapp' => $a->notificacoes->map(fn ($n) => [
                    'tipo' => $n->tipo->rotulo(),
                    'status' => $n->status->rotulo(),
                    'em' => ($n->enviado_em ?? $n->created_at)?->toIso8601String(),
                ])->all(),
            ])->all(),
            'consentimentos' => $paciente->aceites->sortBy('aceito_em')->values()->map(fn (AceitePrivacidade $c) => [
                'termo_versao' => $c->termo?->versao,
                'aceito_em' => $c->aceito_em?->toIso8601String(),
                'autorizou_whatsapp' => $c->consentiu_whatsapp,
                'ip' => $c->ip,
            ])->all(),
        ];

        $this->auditoria->registrar(AcaoAuditoria::Exportou, $paciente, 'Exportou os dados do paciente');

        return $dados;
    }

    /**
     * Registra que o paciente não quer mais receber WhatsApp (o aceite mais recente vale).
     */
    public function revogarWhatsapp(Paciente $paciente, string $por): void
    {
        if (! $paciente->consentiuWhatsapp()) {
            return;
        }

        AceitePrivacidade::create([
            'paciente_id' => $paciente->id,
            'termo_privacidade_id' => TermoPrivacidade::vigente()->id,
            'consentiu_whatsapp' => false,
            'aceito_em' => now(),
            'ip' => Request::ip(),
        ]);

        $this->auditoria->registrar(AcaoAuditoria::Alterou, $paciente,
            $por === 'paciente' ? 'Paciente revogou o WhatsApp (link)' : 'WhatsApp revogado no painel',
            userId: $por === 'paciente' ? null : auth()->id());
    }

    /**
     * Eliminação a pedido do titular: remove nome, telefone, observações e links.
     *
     * O histórico de agendamentos fica, sem identificar a pessoa (estatística da agenda).
     * Consultas futuras são canceladas. Os registros de aceite permanecem como prova
     * de consentimento, sem IP.
     */
    public function anonimizar(Paciente $paciente): void
    {
        if ($paciente->anonimizado_em) {
            return;
        }

        DB::transaction(function () use ($paciente) {
            $futuras = $paciente->agendamentos()
                ->whereIn('status', StatusAgendamento::ocupamHorario())
                ->where('inicio', '>', now())
                ->update(['status' => StatusAgendamento::Cancelado, 'cancelado_em' => now(), 'cancelado_por' => 'lgpd']);

            $paciente->agendamentos()->update([
                'observacao' => null,
                'token_gestao_hash' => null,
                'token_gestao_cifrado' => null,
            ]);

            $paciente->aceites()->update(['ip' => null]);

            $paciente->forceFill([
                'nome' => self::NOME_ANONIMO,
                'telefone' => null,
                'anonimizado_em' => now(),
            ])->save();

            $this->auditoria->registrar(AcaoAuditoria::Anonimizou, $paciente, 'Dados do paciente eliminados (anonimizado)', [
                'consultas_futuras_canceladas' => $futuras,
            ]);
        });
    }
}
