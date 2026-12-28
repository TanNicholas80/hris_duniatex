<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_profiles', function (Blueprint $table): void {
            $table->string('kk_number', 16)->nullable()->after('ktp_path');
            $table->string('kk_path')->nullable()->after('kk_number');
            $table->string('bpjs_kesehatan_number', 30)->nullable()->after('kk_path');
            $table->string('bpjs_ketenagakerjaan_number', 30)->nullable()->after('bpjs_kesehatan_number');
        });
    }

    public function down(): void
    {
        Schema::table('employee_profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'kk_number',
                'kk_path',
                'bpjs_kesehatan_number',
                'bpjs_ketenagakerjaan_number',
            ]);
        });
    }
};
