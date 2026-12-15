<?php

namespace App\Models;

use App\Enums\Perfil;
use App\Notifications\RedefinirSenha;
use App\Tenancy\BelongsToTenant;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Usuário do painel (médico ou secretária). Sempre pertence a um cliente.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property string $email
 * @property Perfil $perfil
 * @property bool $ativo
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BelongsToTenant, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'perfil', 'ativo'];

    protected $hidden = ['password', 'remember_token', 'token_calendario_hash', 'token_calendario_cifrado'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'token_calendario_cifrado' => 'encrypted',
            'ultimo_acesso_em' => 'datetime',
            'password' => 'hashed',
            'perfil' => Perfil::class,
            'ativo' => 'boolean',
        ];
    }

    public function ehMedico(): bool
    {
        return $this->perfil === Perfil::Medico;
    }

    public function setEmailAttribute(string $valor): void
    {
        $this->attributes['email'] = mb_strtolower(trim($valor));
    }

    /**
     * E-mail de redefinição de senha em português, com o link no domínio do cliente.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new RedefinirSenha($token));
    }
}
