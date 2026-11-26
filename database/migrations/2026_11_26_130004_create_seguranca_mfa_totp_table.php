<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seguranca.mfa_totp', function (Blueprint $table): void {
            $table->integer('ref_cod_usuario')->primary();
            $table->text('secret_encrypted');
            $table->timestamp('enabled_at')->nullable();
            $table->json('recovery_codes_json')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seguranca.mfa_totp');
    }
};
