<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'nome');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('cognome')->default('')->after('nome');
            $table->string('role')->default('utente')->after('email');
            $table->foreignId('gruppo_id')->nullable()->after('role')->constrained('gruppi')->nullOnDelete();
            $table->string('indirizzo')->nullable()->after('gruppo_id');
            $table->string('cap', 10)->nullable()->after('indirizzo');
            $table->string('citta')->nullable()->after('cap');
            $table->string('codice_fiscale', 16)->nullable()->after('citta');
            $table->string('telefono')->nullable()->after('codice_fiscale');
            $table->string('istituto_bancario')->nullable()->after('telefono');
            $table->string('iban', 34)->nullable()->after('istituto_bancario');
            $table->boolean('active')->default(true)->after('iban');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gruppo_id');
            $table->dropColumn([
                'cognome', 'role', 'indirizzo', 'cap', 'citta',
                'codice_fiscale', 'telefono', 'istituto_bancario', 'iban', 'active',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('nome', 'name');
        });
    }
};
