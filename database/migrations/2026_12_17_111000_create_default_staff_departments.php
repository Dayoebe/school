<?php

use App\Models\StaffDepartment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('schools')
            ->orderBy('id')
            ->pluck('id')
            ->each(fn ($schoolId) => StaffDepartment::ensureDefaultsForSchool((int) $schoolId));
    }

    public function down(): void
    {
        // Keep department records because staff profiles may already reference them.
    }
};
