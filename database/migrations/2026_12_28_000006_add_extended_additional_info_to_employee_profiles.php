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
            // Structured details for Severe Illness (Tahun? Berapa Lama? Jenis Sakit?)
            $table->unsignedSmallInteger('severe_illness_year')->nullable()->after('has_severe_illness');
            $table->string('severe_illness_duration', 100)->nullable()->after('severe_illness_year');
            $table->string('severe_illness_type', 255)->nullable()->after('severe_illness_duration');

            // Kecelakaan lalu lintas / lainnya
            $table->boolean('has_traffic_accident')->nullable()->after('severe_illness_detail');
            $table->unsignedSmallInteger('traffic_accident_year')->nullable()->after('has_traffic_accident');
            $table->string('traffic_accident_type', 255)->nullable()->after('traffic_accident_year');
            $table->string('traffic_accident_impact', 255)->nullable()->after('traffic_accident_type');

            // Psikotest
            $table->boolean('has_psychotest')->nullable()->after('traffic_accident_impact');
            $table->unsignedSmallInteger('psychotest_year')->nullable()->after('has_psychotest');
            $table->string('psychotest_location', 255)->nullable()->after('psychotest_year');
            $table->string('psychotest_purpose', 255)->nullable()->after('psychotest_location');

            // Perawatan psikologi, pelatihan militer/menwa, manipulasi data, uang perusahaan/pelanggan
            $table->boolean('has_psychological_treatment')->nullable()->after('psychotest_purpose');
            $table->boolean('has_military_training')->nullable()->after('has_psychological_treatment');
            $table->boolean('has_manipulated_data')->nullable()->after('has_military_training');
            $table->boolean('has_misused_funds')->nullable()->after('has_manipulated_data');

            // Berurusan dengan polisi & obat-obatan terlarang
            $table->boolean('has_police_record')->nullable()->after('has_misused_funds');
            $table->string('police_record_detail', 500)->nullable()->after('has_police_record');
            $table->boolean('has_drug_involvement')->nullable()->after('police_record_detail');
            $table->string('drug_involvement_detail', 500)->nullable()->after('has_drug_involvement');

            // Senang membaca & Urutan prinsip dasar bekerja
            $table->boolean('likes_reading')->nullable()->after('drug_involvement_detail');
            $table->string('favorite_reading', 500)->nullable()->after('likes_reading');
            $table->json('work_principles_order')->nullable()->after('favorite_reading');
        });
    }

    public function down(): void
    {
        Schema::table('employee_profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'severe_illness_year',
                'severe_illness_duration',
                'severe_illness_type',
                'has_traffic_accident',
                'traffic_accident_year',
                'traffic_accident_type',
                'traffic_accident_impact',
                'has_psychotest',
                'psychotest_year',
                'psychotest_location',
                'psychotest_purpose',
                'has_psychological_treatment',
                'has_military_training',
                'has_manipulated_data',
                'has_misused_funds',
                'has_police_record',
                'police_record_detail',
                'has_drug_involvement',
                'drug_involvement_detail',
                'likes_reading',
                'favorite_reading',
                'work_principles_order',
            ]);
        });
    }
};
