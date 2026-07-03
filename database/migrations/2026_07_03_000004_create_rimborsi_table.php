<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rimborsi', function (Blueprint $table) {
            $table->id();
            $table->string('riferimento')->unique();
            $table->string('motivo');
            $table->string('stato')->default('in_lavorazione');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('gruppo_id')->nullable()->constrained('gruppi')->nullOnDelete();
            $table->string('localita')->nullable();
            $table->dateTime('data_partenza')->nullable();
            $table->dateTime('data_rientro')->nullable();
            $table->text('motivazione_approfondimenti')->nullable();
            $table->string('protocollo_numero_pratica')->nullable();
            $table->string('protocollo_so')->nullable();
            $table->string('protocollo_sosec')->nullable();
            $table->string('protocollo_delibera_cc')->nullable();
            $table->string('distinta_bancaria_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rimborsi');
    }
};
