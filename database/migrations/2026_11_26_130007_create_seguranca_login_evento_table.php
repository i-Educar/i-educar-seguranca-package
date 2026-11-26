<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seguranca.login_evento', function (Blueprint $table): void {
            $table->id();
            $table->integer('ref_cod_usuario');
            $table->string('ip', 45);
            $table->text('user_agent');
            $table->string('device_label')->nullable();
            $table->enum('resultado', ['ok', 'falha', 'mfa_ok', 'mfa_falha', 'passkey_ok', 'revogado']);
            $table->timestamp('created_at')->useCurrent();
            
            $table->index('ref_cod_usuario');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seguranca.login_evento');
    }
};
