<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notificações ao paciente (WhatsApp): uma linha por mensagem.
 *
 * A chave única (agendamento, tipo, referência) garante que a mesma mensagem não seja
 * enviada duas vezes, mesmo que o cron rode várias vezes. A referência é o horário da
 * consulta: se ela for remarcada, um novo lembrete/confirmação pode ser enviado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agendamento_id')->constrained('agendamentos')->cascadeOnDelete();
            $table->string('tipo', 20);                 // confirmacao | lembrete
            $table->string('canal', 20)->default('whatsapp');
            $table->string('referencia', 40);           // início da consulta (ISO 8601, UTC)
            $table->string('status', 20)->default('pendente');
            $table->unsignedTinyInteger('tentativas')->default(0);
            $table->string('mensagem_id')->nullable();  // id devolvido pela Meta
            $table->string('erro', 500)->nullable();
            $table->timestamp('enviado_em')->nullable();
            $table->timestamps();

            $table->unique(['agendamento_id', 'tipo', 'referencia']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificacoes');
    }
};
