<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LGPD: versões do termo de privacidade de cada cliente e o aceite de cada paciente,
 * incluindo o consentimento (opcional e separado) para mensagens pelo WhatsApp.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('termos_privacidade', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('versao');
            $table->longText('texto');                  // Markdown simples
            $table->timestamp('vigente_desde');
            $table->timestamps();

            $table->unique(['tenant_id', 'versao']);
        });

        Schema::create('aceites_privacidade', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('termo_privacidade_id')->constrained('termos_privacidade')->restrictOnDelete();
            $table->foreignId('agendamento_id')->nullable()->constrained('agendamentos')->nullOnDelete();
            $table->boolean('consentiu_whatsapp')->default(false); // confirmação e lembrete pelo WhatsApp
            $table->timestamp('aceito_em');
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'paciente_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aceites_privacidade');
        Schema::dropIfExists('termos_privacidade');
    }
};
