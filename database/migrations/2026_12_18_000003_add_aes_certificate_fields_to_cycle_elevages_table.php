<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cycle_elevages', function (Blueprint $table): void {
            $table->longText('certificat_ciphertext')->nullable()->after('certificat_sha256');
            $table->string('certificat_nonce', 24)->nullable()->after('certificat_ciphertext');
            $table->string('certificat_tag', 24)->nullable()->after('certificat_nonce');
        });
    }

    public function down(): void
    {
        Schema::table('cycle_elevages', function (Blueprint $table): void {
            $table->dropColumn([
                'certificat_ciphertext',
                'certificat_nonce',
                'certificat_tag',
            ]);
        });
    }
};
