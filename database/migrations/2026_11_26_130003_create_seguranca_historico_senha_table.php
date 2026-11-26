<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seguranca.historico_senha', function (Blueprint $table): void {
            $table->id();
            $table->integer('ref_cod_usuario');
            $table->string('password_hash');
            $table->timestamp('created_at')->useCurrent();
            
            $table->index('ref_cod_usuario');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seguranca.historico_senha');
    }
};
