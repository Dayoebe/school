<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'house_challenge_participations', 'student_house_badges', 'house_point_transactions',
            'house_point_awards', 'house_challenges', 'house_badges', 'house_point_rules',
            'school_house_memberships', 'school_houses',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        $names = [
            'view house points', 'manage houses', 'award house points', 'deduct house points',
            'approve house point awards', 'manage house challenges',
        ];
        $permissionIds = DB::table('permissions')->whereIn('name', $names)->pluck('id');
        DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('model_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }

    public function down(): void
    {
        // This correction intentionally does not restore an out-of-scope feature.
    }
};
