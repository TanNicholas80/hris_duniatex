<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_mpps', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('master_job_titles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('employee_profiles', function (Blueprint $table): void {
            // Section 7: Kontrak Kerja (tergantung status kewarganegaraan WNI / WNA)
            $table->date('contract_start_date')->nullable()->after('work_principles_order');
            $table->date('contract_end_date')->nullable()->after('contract_start_date');
            $table->decimal('salary', 15, 2)->nullable()->after('contract_end_date');
            $table->string('leave_entitlement', 100)->nullable()->after('salary');
            $table->decimal('accommodation_allowance', 15, 2)->nullable()->after('leave_entitlement');
            $table->boolean('facility_house')->default(false)->after('accommodation_allowance');
            $table->boolean('facility_car')->default(false)->after('facility_house');
            $table->string('bank_name', 100)->nullable()->after('facility_car');
            $table->string('bank_account_number', 50)->nullable()->after('bank_name');

            // Section 8: Status Karyawan
            $table->string('employee_code', 9)->nullable()->unique()->after('bank_account_number');
            $table->date('join_date')->nullable()->after('employee_code');
            $table->date('resign_date')->nullable()->after('join_date');
            $table->foreignId('mpp_id')->nullable()->after('resign_date')->constrained('master_mpps')->restrictOnDelete();
            $table->foreignId('job_title_id')->nullable()->after('mpp_id')->constrained('master_job_titles')->restrictOnDelete();
            $table->string('payroll_branch', 150)->nullable()->after('job_title_id');
            $table->string('work_location', 150)->nullable()->after('payroll_branch');
        });
    }

    public function down(): void
    {
        Schema::table('employee_profiles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('mpp_id');
            $table->dropConstrainedForeignId('job_title_id');
            $table->dropColumn([
                'contract_start_date',
                'contract_end_date',
                'salary',
                'leave_entitlement',
                'accommodation_allowance',
                'facility_house',
                'facility_car',
                'bank_name',
                'bank_account_number',
                'employee_code',
                'join_date',
                'resign_date',
                'payroll_branch',
                'work_location',
            ]);
        });

        Schema::dropIfExists('master_job_titles');
        Schema::dropIfExists('master_mpps');
    }
};
