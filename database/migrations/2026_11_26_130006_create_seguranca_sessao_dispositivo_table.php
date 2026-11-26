<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seguranca.sessao_dispositivo', function (Blueprint $table): void {
            $table->id();
            $table->integer('ref_cod_usuario');
            $table->string('session_id')->index();
            $table->string('ip', 45);
            $table->text('user_agent');
            $table->string('device_label')->nullable();
            $table->string('platform')->nullable();
            $table->string('browser')->nullable();
            $table->string('cookie_id')->nullable();
            $table->timestamp('last_seen_at')->useCurrent();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('revoked_at')->nullable();
            
            $table->index('ref_cod_usuario');
            $table->index(['ref_cod_usuario', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seguranca.sessao_dispositivo');
    }
};
