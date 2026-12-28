<?php

declare(strict_types=1);

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'admin')
            ->update(['role' => UserRole::SuperAdmin->value]);
    }

    public function down(): void
    {
        DB::table('users')
            ->where('role', UserRole::SuperAdmin->value)
            ->update(['role' => 'admin']);
    }
};
