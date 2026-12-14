<?php

namespace App\Http\Controllers\Publico;

use App\Enums\StatusAgendamento;
use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Services\Agenda\AgendarConsulta;
use App\Services\Agenda\CalculadoraHorarios;
use App\Services\Agenda\Exceptions\HorarioIndisponivel;
use App\Services\Agenda\GerenciarAgendamento;
use App\Services\Lgpd\DadosDoPaciente;
use App\Support\DataLocal;
use App\Support\Telefone;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Link seguro enviado ao paciente: ver, cancelar, remarcar e adicionar ao calendário.
 *
 * O token tem 48 caracteres aleatórios; no banco fica apenas o hash (SHA-256).
 * O link deixa de funcionar depois do horário da consulta.
 */
class ConsultaController extends Controller
{
    public function __construct(private GerenciarAgendamento $gerenciar, private CalculadoraHorarios $calculadora) {}

    public function ver(string $token): View
    {
        $agendamento = $this->buscar($token);

        return view('publico.consulta.ver', [
            'agendamento' => $agendamento,
            'token' => $token,
            'podeAlterar' => $this->gerenciar->pacientePodeAlterar($agendamento),
            'telefone' => Telefone::mascarar($agendamento->paciente->telefone),
            'recebeWhatsapp' => $agendamento->paciente->consentiuWhatsapp(),
        ]);
    }

    /**
     * O paciente pode parar de receber WhatsApp a qualquer momento (LGPD: revogação do consentimento).
     */
    public function pararWhatsapp(string $token, DadosDoPaciente $lgpd): RedirectResponse
    {
        $agendamento = $this->buscar($token);
        $lgpd->revogarWhatsapp($agendamento->paciente, 'paciente');

        return redirect()->route('consulta.ver', $token)->with('status', 'Pronto: você não receberá mais mensagens pelo WhatsApp.');
    }

    public function confirmarCancelamento(string $token): View|RedirectResponse
    {
        $agendamento = $this->buscar($token);

        if (! $this->gerenciar->pacientePodeAlterar($agendamento)) {
            return redirect()->route('consulta.ver', $token);
        }

        return view('publico.consulta.cancelar', compact('agendamento', 'token'));
    }

    public function cancelar(string $token): RedirectResponse
    {
        $agendamento = $this->buscar($token);

        if (! $this->gerenciar->pacientePodeAlterar($agendamento)) {
            return redirect()->route('consulta.ver', $token)->with('aviso', 'O prazo para cancelar pelo link já passou. Fale com o consultório.');
        }

        $this->gerenciar->cancelar($agendamento, 'paciente');

        return redirect()->route('consulta.ver', $token)->with('status', 'Sua consulta foi cancelada.');
    }

    public function remarcar(Request $request, string $token): View|RedirectResponse
    {
        $agendamento = $this->buscar($token);

        if (! $this->gerenciar->pacientePodeAlterar($agendamento)) {
            return redirect()->route('consulta.ver', $token);
        }

        $tipo = $agendamento->tipoConsulta;
        $local = $agendamento->local;
        $data = $request->query('data');

        // Passo 2: horários do dia escolhido.
        if (is_string($data) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            $dia = CarbonImmutable::createFromFormat('!Y-m-d', $data, DataLocal::fuso());
            $horarios = $this->calculadora->horariosDoDia($tipo, $local, $dia, ignorarAgendamentoId: $agendamento->id);

            return view('publico.consulta.remarcar-horario', compact('agendamento', 'token', 'dia', 'horarios'));
        }

        // Passo 1: dias com vaga.
        $dias = array_keys($this->calculadora->disponibilidade($tipo, $local, DataLocal::hoje(), DataLocal::hoje()->addYear(), ignorarAgendamentoId: $agendamento->id));

        return view('publico.consulta.remarcar-data', [
            'agendamento' => $agendamento,
            'token' => $token,
            'dias' => array_map(fn ($d) => CarbonImmutable::parse($d, DataLocal::fuso()), array_slice($dias, 0, 16)),
        ]);
    }

    public function salvarRemarcacao(Request $request, string $token): RedirectResponse
    {
        $agendamento = $this->buscar($token);

        if (! $this->gerenciar->pacientePodeAlterar($agendamento)) {
            return redirect()->route('consulta.ver', $token)->with('aviso', 'O prazo para remarcar pelo link já passou. Fale com o consultório.');
        }

        $valor = (string) $request->input('inicio');
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $valor), 422);
        $novoInicio = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $valor, DataLocal::fuso());

        try {
            $this->gerenciar->remarcar($agendamento, $novoInicio, 'paciente');
        } catch (HorarioIndisponivel) {
            return redirect()->route('consulta.remarcar', [$token, 'data' => $novoInicio->format('Y-m-d')])
                ->with('aviso', 'Esse horário acabou de ser ocupado. Escolha outro, por favor.');
        }

        return redirect()->route('consulta.ver', $token)->with('status', 'Pronto! Sua consulta foi remarcada.');
    }

    /**
     * Arquivo .ics para adicionar ao calendário do celular.
     */
    public function calendario(string $token): Response
    {
        $a = $this->buscar($token);
        abort_if($a->status === StatusAgendamento::Cancelado, 404);

        $tenant = $a->tenant;
        $escapar = fn (?string $t) => str_replace(['\\', ';', ',', "\n"], ['\\\\', '\;', '\,', '\n'], (string) $t);
        $endereco = collect([$a->local->nome, $a->local->endereco, $a->local->cidade])->filter()->implode(', ');

        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Agenda Medica//PT-BR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:agendamento-'.$a->id.'@'.($tenant->dominioPrincipal() ?? 'agenda'),
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$a->inicio->utc()->format('Ymd\THis\Z'),
            'DTEND:'.$a->fim->utc()->format('Ymd\THis\Z'),
            'SUMMARY:'.$escapar($a->tipoConsulta->nome.' — '.$tenant->nome),
            'LOCATION:'.$escapar($endereco),
            'DESCRIPTION:'.$escapar('Para cancelar ou remarcar: '.route('consulta.ver', $token)),
            'BEGIN:VALARM',
            'TRIGGER:-PT2H',
            'ACTION:DISPLAY',
            'DESCRIPTION:'.$escapar('Consulta em 2 horas'),
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ])."\r\n";

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="consulta.ics"',
        ]);
    }

    private function buscar(string $token): Agendamento
    {
        abort_unless(strlen($token) === 48 && ctype_alnum($token), 404);

        $agendamento = Agendamento::with('local', 'tipoConsulta', 'paciente', 'tenant.dominios')
            ->where('token_gestao_hash', AgendarConsulta::hashToken($token))
            ->firstOr(fn () => abort(404));

        // Link expira depois do horário da consulta.
        abort_if($agendamento->fim->isPast(), 410, 'Este link expirou porque a consulta já passou.');

        return $agendamento;
    }
}
