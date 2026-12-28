<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_occupations', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->boolean('requires_custom_text')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('employee_family_members', function (Blueprint $table): void {
            $table->foreignId('occupation_id')
                ->nullable()
                ->after('education_level_id')
                ->constrained('master_occupations')
                ->restrictOnDelete();
            $table->string('occupation_other', 150)->nullable()->after('occupation_id');
        });
    }

    public function down(): void
    {
        Schema::table('employee_family_members', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('occupation_id');
            $table->dropColumn('occupation_other');
        });

        Schema::dropIfExists('master_occupations');
    }
};
