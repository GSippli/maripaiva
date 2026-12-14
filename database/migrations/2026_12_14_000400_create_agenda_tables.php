<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configuração da agenda de cada cliente: locais, tipos de consulta,
 * horários de atendimento e bloqueios (férias, feriados).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nome');                     // Ex.: "Consultório Niterói"
            $table->string('endereco')->nullable();
            $table->string('cidade')->nullable();
            $table->string('link_mapa', 500)->nullable();
            $table->string('instrucoes')->nullable();   // Ex.: "Sala 302, apresentar documento na portaria"
            $table->boolean('ativo')->default(true);
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('tipos_consulta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nome');                     // Ex.: "Primeira consulta"
            $table->string('descricao')->nullable();
            $table->unsignedSmallInteger('duracao_minutos');
            $table->boolean('agendamento_online')->default(true); // false = só a secretária marca
            $table->boolean('ativo')->default(true);
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->timestamps();
        });

        // Em quais locais cada tipo é atendido. Sem nenhum vínculo = atendido em todos.
        Schema::create('local_tipo_consulta', function (Blueprint $table) {
            $table->foreignId('local_id')->constrained('locais')->cascadeOnDelete();
            $table->foreignId('tipo_consulta_id')->constrained('tipos_consulta')->cascadeOnDelete();
            $table->primary(['local_id', 'tipo_consulta_id']);
        });

        Schema::create('horarios_atendimento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('local_id')->constrained('locais')->cascadeOnDelete();
            $table->unsignedTinyInteger('dia_semana');  // 0 = domingo ... 6 = sábado
            $table->time('inicio');                     // Horário local do cliente
            $table->time('fim');
            $table->timestamps();

            $table->index(['tenant_id', 'local_id', 'dia_semana']);
        });

        Schema::create('bloqueios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('local_id')->nullable()->constrained('locais')->cascadeOnDelete(); // null = todos os locais
            $table->dateTime('inicio');                 // UTC
            $table->dateTime('fim');                    // UTC
            $table->string('motivo')->nullable();       // Ex.: "Férias", "Feriado", "Congresso"
            $table->timestamps();

            $table->index(['tenant_id', 'inicio', 'fim']);
        });

        Schema::create('pacientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nome');
            $table->string('telefone', 20)->nullable(); // E.164 (+5521999999999). Vários pacientes podem ter o mesmo telefone.
            $table->timestamp('anonimizado_em')->nullable(); // LGPD: dados pessoais apagados
            $table->timestamps();

            $table->index(['tenant_id', 'telefone']);
        });

        Schema::create('agendamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->restrictOnDelete();
            $table->foreignId('tipo_consulta_id')->constrained('tipos_consulta')->restrictOnDelete();
            $table->foreignId('local_id')->constrained('locais')->restrictOnDelete();
            $table->dateTime('inicio');                 // UTC
            $table->dateTime('fim');                    // UTC
            $table->string('status', 20);               // ver App\Enums\StatusAgendamento
            $table->string('origem', 20);               // online | painel
            $table->string('token_gestao_hash', 64)->nullable()->unique(); // link de cancelar/remarcar (só o hash)
            $table->string('observacao', 500)->nullable(); // Observação administrativa (NUNCA dados clínicos)
            $table->timestamp('cancelado_em')->nullable();
            $table->string('cancelado_por', 20)->nullable(); // paciente | painel
            $table->timestamps();

            $table->index(['tenant_id', 'inicio']);
            $table->index(['tenant_id', 'status', 'inicio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agendamentos');
        Schema::dropIfExists('pacientes');
        Schema::dropIfExists('bloqueios');
        Schema::dropIfExists('horarios_atendimento');
        Schema::dropIfExists('local_tipo_consulta');
        Schema::dropIfExists('tipos_consulta');
        Schema::dropIfExists('locais');
    }
};
