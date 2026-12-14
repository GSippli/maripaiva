<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cópia cifrada (APP_KEY) do token do link do paciente.
 *
 * A busca continua sendo pelo hash. A cópia cifrada existe para que o link possa ser
 * reenviado (WhatsApp, botão "copiar link" no painel) sem gerar um token novo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agendamentos', function (Blueprint $table) {
            $table->text('token_gestao_cifrado')->nullable()->after('token_gestao_hash');
        });
    }

    public function down(): void
    {
        Schema::table('agendamentos', function (Blueprint $table) {
            $table->dropColumn('token_gestao_cifrado');
        });
    }
};
