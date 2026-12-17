<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cycle_elevages', function (Blueprint $table): void {
            $table->string('certificat_sha256', 64)->nullable()->after('notes');
            $table->string('certificat_signature', 128)->nullable()->after('certificat_sha256');
            $table->string('certificat_key_id', 32)->nullable()->after('certificat_signature');
            $table->string('certificat_algorithm', 64)->nullable()->after('certificat_key_id');
            $table->timestamp('certificat_scelle_at')->nullable()->after('certificat_algorithm');
        });
    }

    public function down(): void
    {
        Schema::table('cycle_elevages', function (Blueprint $table): void {
            $table->dropColumn([
                'certificat_sha256',
                'certificat_signature',
                'certificat_key_id',
                'certificat_algorithm',
                'certificat_scelle_at',
            ]);
        });
    }
};
