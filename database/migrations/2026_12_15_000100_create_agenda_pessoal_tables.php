<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agenda pessoal da médica: plantões e compromissos, avulsos ou repetidos toda semana.
 * Não guarda nenhum dado de paciente.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Regra de repetição ("todo sábado, plantão de 12h no Hospital X").
        Schema::create('compromisso_series', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->string('titulo', 120);
            $table->string('lugar', 160)->nullable();
            $table->time('hora_inicio');
            $table->unsignedSmallInteger('duracao_minutos'); // pode passar da meia-noite (ex.: 720, 1440)
            $table->json('dias_semana');                     // 1 = segunda ... 7 = domingo
            $table->unsignedTinyInteger('intervalo_semanas')->default(1);
            $table->date('data_inicio');
            $table->date('data_fim')->nullable();            // null = sem data para acabar
            $table->boolean('bloqueia_agenda')->default(true);
            $table->text('observacao')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'data_fim']);
        });

        // Cada ocorrência na agenda (avulsa ou gerada por uma série).
        Schema::create('compromissos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('serie_id')->nullable()->constrained('compromisso_series')->nullOnDelete();
            $table->date('data_original')->nullable();       // dia desta ocorrência dentro da série
            $table->boolean('editado')->default(false);      // alterado à mão: a série não mexe mais nele
            $table->string('tipo', 20);
            $table->string('titulo', 120);
            $table->string('lugar', 160)->nullable();
            $table->dateTime('inicio');
            $table->dateTime('fim');
            $table->boolean('bloqueia_agenda')->default(true);
            $table->text('observacao')->nullable();
            $table->string('cobrindo_colega', 120)->nullable();   // plantão que ela pegou de um colega
            $table->string('repassado_para', 120)->nullable();    // plantão que ela passou para um colega
            $table->string('repassado_contato', 40)->nullable();
            $table->dateTime('repassado_em')->nullable();
            $table->dateTime('cancelado_em')->nullable();         // ocorrência de série removida (não volta a ser gerada)
            $table->timestamps();

            $table->unique(['serie_id', 'data_original']);
            $table->index(['tenant_id', 'inicio']);
        });

        // Link privado para assinar a agenda no calendário do celular.
        Schema::table('users', function (Blueprint $table) {
            $table->string('token_calendario_hash', 64)->nullable()->unique();
            $table->text('token_calendario_cifrado')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['token_calendario_hash', 'token_calendario_cifrado']));
        Schema::dropIfExists('compromissos');
        Schema::dropIfExists('compromisso_series');
    }
};
