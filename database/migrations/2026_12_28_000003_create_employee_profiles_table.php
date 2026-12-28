<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            // Section 1: Identitas Diri
            $table->string('photo_path')->nullable();
            $table->string('full_name')->nullable();
            $table->string('ktp_number', 16)->nullable()->unique();
            $table->string('ktp_path')->nullable();
            $table->string('birth_place', 120)->nullable();
            $table->date('birth_date')->nullable();
            $table->text('domicile_address')->nullable();
            $table->string('phone_number', 25)->nullable();
            $table->string('home_phone', 25)->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone', 25)->nullable();
            $table->string('emergency_contact_relation', 100)->nullable();

            $table->foreignId('gender_id')->nullable()->constrained('master_genders')->restrictOnDelete();
            $table->foreignId('religion_id')->nullable()->constrained('master_religions')->restrictOnDelete();
            $table->string('religion_other', 100)->nullable();
            $table->foreignId('nationality_id')->nullable()->constrained('master_nationalities')->restrictOnDelete();
            $table->foreignId('country_id')->nullable()->constrained('master_countries')->restrictOnDelete();
            $table->foreignId('ethnicity_id')->nullable()->constrained('master_ethnicities')->restrictOnDelete();
            $table->unsignedTinyInteger('child_order')->nullable();
            $table->foreignId('marital_status_id')->nullable()->constrained('master_marital_statuses')->restrictOnDelete();
            $table->date('marriage_date')->nullable();

            // Section 6: Keterangan Lain
            $table->decimal('weight_kg', 5, 1)->nullable();
            $table->boolean('is_smoker')->nullable();
            $table->boolean('has_vision_impairment')->nullable();
            $table->string('vision_impairment_detail')->nullable();
            $table->boolean('has_severe_illness')->nullable();
            $table->text('severe_illness_detail')->nullable();

            // Persisted Completeness Metrics
            $table->unsignedTinyInteger('profile_completion_percentage')->default(0)->index();
            $table->boolean('is_profile_complete')->default(false)->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_profiles');
    }
};
