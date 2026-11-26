<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seguranca.politica_senha', function (Blueprint $table): void {
            $table->id();
            $table->integer('min_length')->default(8);
            $table->boolean('require_upper')->default(true);
            $table->boolean('require_lower')->default(true);
            $table->boolean('require_number')->default(true);
            $table->boolean('require_symbol')->default(false);
            $table->integer('history_count')->default(5);
            $table->integer('max_age_days')->default(90);
            $table->integer('lockout_attempts')->default(5);
            $table->integer('lockout_minutes')->default(15);
            $table->timestamps();
        });

        // Inserir política padrão
        DB::table('seguranca.politica_senha')->insert([
            'min_length' => config('seguranca.politica_senha.min_length', 8),
            'require_upper' => config('seguranca.politica_senha.require_upper', true),
            'require_lower' => config('seguranca.politica_senha.require_lower', true),
            'require_number' => config('seguranca.politica_senha.require_number', true),
            'require_symbol' => config('seguranca.politica_senha.require_symbol', false),
            'history_count' => config('seguranca.politica_senha.history_count', 5),
            'max_age_days' => config('seguranca.politica_senha.max_age_days', 90),
            'lockout_attempts' => config('seguranca.politica_senha.lockout_attempts', 5),
            'lockout_minutes' => config('seguranca.politica_senha.lockout_minutes', 15),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('seguranca.politica_senha');
    }
};
