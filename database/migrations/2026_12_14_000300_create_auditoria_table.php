<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de auditoria (LGPD): quem acessou e alterou o quê, e quando.
 * Registros com mais de config('tenancy.auditoria_retencao_dias') dias são apagados automaticamente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // null = paciente ou sistema
            $table->string('acao', 40);                // ver App\Enums\AcaoAuditoria
            $table->nullableMorphs('auditavel');       // registro afetado
            $table->string('descricao')->nullable();   // resumo legível
            $table->json('dados')->nullable();         // antes/depois (sem dados sensíveis desnecessários)
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria');
    }
};
