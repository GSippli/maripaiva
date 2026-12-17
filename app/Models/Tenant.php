<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

/**
 * Um cliente do sistema (médico ou clínica).
 *
 * @property int $id
 * @property string $nome
 * @property string $slug
 * @property string|null $especialidade
 * @property string|null $registro_profissional
 * @property string $fuso_horario
 * @property array|null $marca
 * @property array|null $configuracoes
 * @property bool $ativo
 */
class Tenant extends Model
{
    use HasFactory;

    protected $fillable = [
        'nome',
        'slug',
        'especialidade',
        'registro_profissional',
        'fuso_horario',
        'marca',
        'configuracoes',
        'ativo',
    ];

    protected function casts(): array
    {
        return [
            'marca' => 'array',
            'configuracoes' => 'array',
            'ativo' => 'boolean',
        ];
    }

    public function dominios(): HasMany
    {
        return $this->hasMany(TenantDomain::class);
    }

    /**
     * Identidade visual completa: valores do cliente sobre os padrões de config/tenancy.php.
     */
    public function marcaCompleta(): array
    {
        return array_merge(config('tenancy.marca'), array_filter($this->marca ?? [], fn ($v) => $v !== null && $v !== ''));
    }

    /**
     * Lê uma configuração do cliente, caindo no padrão de config/tenancy.php.
     */
    public function configuracao(string $chave, mixed $padrao = null): mixed
    {
        $valor = Arr::get($this->configuracoes ?? [], $chave);

        if ($valor === null || $valor === '') {
            return Arr::get(config('tenancy.configuracoes'), $chave, $padrao);
        }

        return $valor;
    }

    /**
     * Fuso horário de exibição (as datas ficam em UTC no banco).
     */
    public function fuso(): string
    {
        return $this->fuso_horario ?: 'America/Sao_Paulo';
    }

    /**
     * Domínio usado para gerar links externos (WhatsApp, e-mail).
     */
    public function dominioPrincipal(): ?string
    {
        return $this->dominios->firstWhere('principal', true)?->dominio
            ?? $this->dominios->first()?->dominio;
    }

    /**
     * Endereço base dos links enviados para fora (WhatsApp, e-mail, link do paciente).
     * Em produção é sempre https://{domínio principal}. Quando o APP_URL aponta para o
     * próprio domínio principal (ex.: cópia no computador, http://127.0.0.1:8765),
     * usa o APP_URL, mantendo esquema e porta.
     */
    public function urlBase(): string
    {
        $dominio = $this->dominioPrincipal();
        $appUrl = rtrim((string) config('app.url'), '/');

        if (! $dominio) {
            return $appUrl;
        }

        if (parse_url($appUrl, PHP_URL_HOST) === $dominio) {
            return $appUrl;
        }

        return 'https://'.$dominio;
    }
}
