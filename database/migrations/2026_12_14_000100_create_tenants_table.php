<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Clientes do sistema (cada médico/clínica é um "tenant") e os domínios de cada um.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('nome');                       // Nome exibido. Ex.: "Dra. Fulana de Tal"
            $table->string('slug')->unique();             // Identificador curto, usado em comandos e pastas
            $table->string('especialidade')->nullable();
            $table->string('registro_profissional')->nullable(); // Ex.: "CRM-RJ 000000"
            $table->string('fuso_horario')->default('America/Sao_Paulo');
            $table->json('marca')->nullable();            // Cores, fontes, logo (ver config/tenancy.php)
            $table->json('configuracoes')->nullable();    // Regras de agenda, textos, mensagens
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('tenant_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('dominio')->unique();          // Sem protocolo e sem porta. Ex.: agenda.exemplo.com.br
            $table->boolean('principal')->default(false); // Usado para gerar links (WhatsApp, e-mail)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_domains');
        Schema::dropIfExists('tenants');
    }
};
