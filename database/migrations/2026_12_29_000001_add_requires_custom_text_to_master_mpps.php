<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_mpps', function (Blueprint $table): void {
            $table->boolean('requires_custom_text')->default(false)->after('name');
        });

        Schema::table('employee_profiles', function (Blueprint $table): void {
            $table->string('mpp_other', 150)->nullable()->after('mpp_id');
        });

        DB::table('master_mpps')
            ->where('name', 'Lain-Lain')
            ->update(['requires_custom_text' => true]);
    }

    public function down(): void
    {
        Schema::table('employee_profiles', function (Blueprint $table): void {
            $table->dropColumn('mpp_other');
        });

        Schema::table('master_mpps', function (Blueprint $table): void {
            $table->dropColumn('requires_custom_text');
        });
    }
};
