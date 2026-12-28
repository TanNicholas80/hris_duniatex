<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_plants', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('employee_profiles', function (Blueprint $table): void {
            $table->foreignId('payroll_plant_id')->nullable()->after('job_title_id')->constrained('master_plants')->restrictOnDelete();
            $table->foreignId('work_plant_id')->nullable()->after('payroll_plant_id')->constrained('master_plants')->restrictOnDelete();
            $table->boolean('is_blacklisted')->default(false)->after('work_location');
        });
    }

    public function down(): void
    {
        Schema::table('employee_profiles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payroll_plant_id');
            $table->dropConstrainedForeignId('work_plant_id');
            $table->dropColumn('is_blacklisted');
        });

        Schema::dropIfExists('master_plants');
    }
};
