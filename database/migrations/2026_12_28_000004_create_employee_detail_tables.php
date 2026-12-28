<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_family_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('family_group', 10);
            $table->string('relation', 20);
            $table->unsignedTinyInteger('sequence')->default(1);
            $table->string('name');
            $table->foreignId('gender_id')->nullable()->constrained('master_genders')->restrictOnDelete();
            $table->unsignedTinyInteger('age')->nullable();
            $table->foreignId('education_level_id')->nullable()->constrained('master_education_levels')->restrictOnDelete();
            $table->string('occupation', 150)->nullable();
            $table->string('marital_status', 10)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'family_group', 'sequence']);
        });

        Schema::create('employee_educations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('level', 30);
            $table->string('school_name');
            $table->string('major', 150)->nullable();
            $table->string('gpa', 20)->nullable();
            $table->unsignedSmallInteger('start_year')->nullable();
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'sort_order']);
        });

        Schema::create('employee_courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('course_name');
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('duration', 100)->nullable();
            $table->string('certificate_status', 20)->default('tidak');
            $table->string('funded_by', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('employee_languages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('language_name', 100);
            $table->string('proficiency', 20)->default('pasif');
            $table->timestamps();

            $table->index(['user_id', 'type']);
        });

        Schema::create('employee_work_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('start_year');
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->text('company_name_address');
            $table->string('position', 150);
            $table->string('salary_and_benefits')->nullable();
            $table->text('reason_for_leaving')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'sort_order']);
        });

        Schema::create('employee_organizations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('organization_name');
            $table->string('type', 100)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('position', 150)->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_organizations');
        Schema::dropIfExists('employee_work_histories');
        Schema::dropIfExists('employee_languages');
        Schema::dropIfExists('employee_courses');
        Schema::dropIfExists('employee_educations');
        Schema::dropIfExists('employee_family_members');
    }
};
