<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cycle_elevages', function (Blueprint $table) {
            $table->decimal('poids_moyen_fin_g', 8, 2)->nullable()->after('poids_moyen_depart_g');
        });

        Schema::table('mortalites', function (Blueprint $table) {
            $table->decimal('poids_moyen_g', 8, 2)->nullable()->after('nombre');
        });
    }

    public function down(): void
    {
        Schema::table('mortalites', function (Blueprint $table) {
            $table->dropColumn('poids_moyen_g');
        });

        Schema::table('cycle_elevages', function (Blueprint $table) {
            $table->dropColumn('poids_moyen_fin_g');
        });
    }
};
