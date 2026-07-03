<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('veicoli', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('targa');
            $table->string('modello');
            $table->string('alimentazione');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('veicoli');
    }
};
