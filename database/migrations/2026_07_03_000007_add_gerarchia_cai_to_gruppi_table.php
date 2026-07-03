<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gruppi', function (Blueprint $table) {
            $table->dropUnique(['nome']);

            $table->string('tipo')->default('sezione')->after('nome');
            $table->string('codice_cai')->nullable()->unique()->after('tipo');
            $table->string('regione')->nullable()->after('codice_cai');
            $table->string('provincia')->nullable()->after('regione');
            $table->foreignId('gruppo_padre_id')->nullable()->after('provincia')
                ->constrained('gruppi')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('gruppi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gruppo_padre_id');
            $table->dropColumn(['tipo', 'codice_cai', 'regione', 'provincia']);
            $table->unique('nome');
        });
    }
};
