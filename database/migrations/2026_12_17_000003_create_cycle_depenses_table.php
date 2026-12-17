<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cycle_depenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cycle_elevage_id')->constrained()->cascadeOnDelete();
            $table->date('date_depense');
            $table->string('categorie', 30);
            $table->string('description', 255);
            $table->decimal('montant', 12, 2);
            $table->timestamps();
            $table->index(['cycle_elevage_id', 'date_depense']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cycle_depenses');
    }
};
