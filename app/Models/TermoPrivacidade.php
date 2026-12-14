<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use App\Tenancy\TenantAtual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Versão do termo de privacidade de um cliente. Uma nova versão é criada a cada alteração;
 * as anteriores ficam guardadas porque os aceites apontam para elas.
 */
class TermoPrivacidade extends Model
{
    use BelongsToTenant;

    protected $table = 'termos_privacidade';

    protected $fillable = ['versao', 'texto', 'vigente_desde'];

    protected function casts(): array
    {
        return ['vigente_desde' => 'datetime', 'versao' => 'integer'];
    }

    /**
     * Termo vigente do cliente atual. Na primeira vez, cria a versão 1 a partir do modelo padrão.
     */
    public function aceites(): HasMany
    {
        return $this->hasMany(AceitePrivacidade::class);
    }

    public static function vigente(): self
    {
        return static::orderByDesc('versao')->first() ?? static::create([
            'versao' => 1,
            'texto' => static::textoPadrao(),
            'vigente_desde' => now(),
        ]);
    }

    /**
     * Modelo genérico (resources/textos/termo-privacidade.md) preenchido com os dados do cliente.
     */
    public static function textoPadrao(): string
    {
        $tenant = app(TenantAtual::class)->obterOuFalhar();
        $contato = collect([
            $tenant->configuracao('whatsapp_contato') ? 'WhatsApp '.$tenant->configuracao('whatsapp_contato') : null,
            $tenant->configuracao('telefone_contato') ? 'telefone '.$tenant->configuracao('telefone_contato') : null,
            $tenant->configuracao('email_contato') ? 'e-mail '.$tenant->configuracao('email_contato') : null,
        ])->filter()->implode(', ');

        return strtr(file_get_contents(resource_path('textos/termo-privacidade.md')), [
            ':nome' => $tenant->nome,
            ':contato' => $contato ? ' ('.$contato.')' : '',
        ]);
    }

    /**
     * HTML seguro do termo (qualquer HTML digitado é escapado).
     */
    public function html(): string
    {
        return Str::markdown($this->texto, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}
