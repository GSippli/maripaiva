<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Usuários do painel (médico e secretária) pertencem a um cliente.
 *
 * O e-mail continua único no sistema inteiro: simplifica a recuperação de senha
 * e evita confusão. Quem trabalha para dois clientes usa um e-mail para cada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')->after('id')->constrained()->restrictOnDelete();
            $table->string('perfil', 20)->after('password');   // ver App\Enums\Perfil
            $table->boolean('ativo')->default(true)->after('perfil');
            $table->timestamp('ultimo_acesso_em')->nullable()->after('ativo');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn(['perfil', 'ativo', 'ultimo_acesso_em']);
        });
    }
};
