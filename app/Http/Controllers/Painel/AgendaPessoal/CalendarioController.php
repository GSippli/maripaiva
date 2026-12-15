<?php

namespace App\Http\Controllers\Painel\AgendaPessoal;

use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Compromisso;
use App\Models\User;
use App\Tenancy\TenantAtual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * "Agenda no celular": um link privado (.ics) que o Google Agenda ou o Calendário do iPhone assinam.
 *
 * LGPD: o calendário leva os plantões e compromissos e as consultas SEM o nome nem o telefone do
 * paciente (só tipo de consulta e local), porque passa a ficar guardado no serviço de calendário.
 */
class CalendarioController extends Controller
{
    public function mostrar(): View
    {
        $token = Auth::user()->token_calendario_cifrado;

        return view('painel.agenda-pessoal.calendario', [
            'link' => $token ? route('calendario.feed', ['token' => $token]) : null,
        ]);
    }

    public function gerar(): RedirectResponse
    {
        $token = Str::random(48);
        Auth::user()->forceFill([
            'token_calendario_hash' => hash('sha256', $token),
            'token_calendario_cifrado' => $token,
        ])->save();

        return redirect()->route('painel.agenda-pessoal.calendario')->with('status', 'Link criado. Links antigos deixaram de funcionar.');
    }

    public function desligar(): RedirectResponse
    {
        Auth::user()->forceFill(['token_calendario_hash' => null, 'token_calendario_cifrado' => null])->save();

        return redirect()->route('painel.agenda-pessoal.calendario')->with('status', 'Link desligado. O calendário do celular para de receber atualizações.');
    }

    /** Público (sem login): protegido pelo token de 48 caracteres. */
    public function feed(string $token, TenantAtual $tenantAtual): Response
    {
        abort_unless(strlen($token) === 48 && ctype_alnum($token), 404);
        $usuario = User::where('token_calendario_hash', hash('sha256', $token))->where('ativo', true)->first();
        abort_unless($usuario && $usuario->ehMedico(), 404);

        $tenant = $tenantAtual->obterOuFalhar();
        $dominio = $tenant->dominioPrincipal() ?? 'agenda';
        $de = now()->subDays(60);
        $ate = now()->addMonths(6);
        $esc = fn (?string $t) => str_replace(['\\', ';', ',', "\r", "\n"], ['\\\\', '\;', '\,', '', '\n'], (string) $t);
        $data = fn ($d) => $d->utc()->format('Ymd\THis\Z');
        $linhas = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Agenda Medica//PT-BR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$esc('Agenda — '.$tenant->nome), 'X-WR-TIMEZONE:'.$tenant->fuso(), 'REFRESH-INTERVAL;VALUE=DURATION:PT1H'];

        $evento = function (string $uid, $inicio, $fim, string $titulo, ?string $lugar, ?string $descricao) use (&$linhas, $esc, $data, $dominio) {
            array_push($linhas, 'BEGIN:VEVENT', "UID:{$uid}@{$dominio}", 'DTSTAMP:'.$data(now()), 'DTSTART:'.$data($inicio), 'DTEND:'.$data($fim),
                'SUMMARY:'.$esc($titulo));
            if ($lugar) {
                $linhas[] = 'LOCATION:'.$esc($lugar);
            }
            if ($descricao) {
                $linhas[] = 'DESCRIPTION:'.$esc($descricao);
            }
            $linhas[] = 'END:VEVENT';
        };

        Compromisso::ativos()->where('user_id', $usuario->id)->whereNull('repassado_para')
            ->where('fim', '>', $de)->where('inicio', '<', $ate)->orderBy('inicio')->get()
            ->each(fn (Compromisso $c) => $evento('compromisso-'.$c->id, $c->inicio, $c->fim,
                $c->titulo.($c->cobrindo_colega ? ' (cobrindo '.$c->cobrindo_colega.')' : ''), $c->lugar, $c->tipo->rotulo()));

        Agendamento::ocupandoHorario()->with(['tipoConsulta', 'local'])
            ->where('fim', '>', $de)->where('inicio', '<', $ate)->orderBy('inicio')->get()
            ->each(fn (Agendamento $a) => $evento('consulta-'.$a->id, $a->inicio, $a->fim,
                'Consulta: '.$a->tipoConsulta->nome, $a->local->nome, 'Detalhes no painel da agenda.'));

        $linhas[] = 'END:VCALENDAR';

        return response(implode("\r\n", $linhas)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Cache-Control' => 'private, max-age=900',
        ]);
    }
}
