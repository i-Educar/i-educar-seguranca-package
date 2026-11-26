<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seguranca.webauthn_credential', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->integer('ref_cod_usuario');
            $table->string('credential_id')->unique();
            $table->text('public_key');
            $table->string('user_handle')->nullable();
            $table->json('transports')->nullable();
            $table->string('aaguid')->nullable();
            $table->string('alias')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            
            $table->index('ref_cod_usuario');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seguranca.webauthn_credential');
    }
};
