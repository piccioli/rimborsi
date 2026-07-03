<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voci_spesa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rimborso_id')->constrained('rimborsi')->cascadeOnDelete();
            $table->string('categoria');
            $table->string('origine');
            $table->string('descrizione');
            $table->date('data');
            $table->decimal('importo', 10, 2);
            $table->string('tipo_documento')->nullable();
            $table->string('localita_partenza')->nullable();
            $table->string('localita_arrivo')->nullable();
            $table->foreignId('veicolo_id')->nullable()->constrained('veicoli')->nullOnDelete();
            $table->unsignedInteger('km')->nullable();
            $table->string('giustificativo_path')->nullable();
            $table->unsignedTinyInteger('affidabilita')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voci_spesa');
    }
};
