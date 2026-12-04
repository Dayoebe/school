<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parent_records', function (Blueprint $table): void {
            $table->string('relationship_type', 40)->default('guardian')->after('student_id');
            $table->boolean('is_primary_contact')->default(false)->after('relationship_type');
            $table->boolean('receives_digest')->default(false)->after('is_primary_contact');
            $table->boolean('can_view_academics')->default(true)->after('receives_digest');
            $table->boolean('can_view_attendance')->default(true)->after('can_view_academics');
            $table->date('active_from')->nullable()->after('can_consent_events');
            $table->date('active_until')->nullable()->after('active_from');
            $table->index(['student_id', 'is_primary_contact'], 'parent_records_student_primary_idx');
            $table->index(['user_id', 'active_until'], 'parent_records_guardian_active_idx');
        });

        foreach (DB::table('parent_records')->select('student_id', DB::raw('MIN(id) as primary_id'))->groupBy('student_id')->get() as $row) {
            DB::table('parent_records')->where('id', $row->primary_id)->update(['is_primary_contact' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('parent_records', function (Blueprint $table): void {
            $table->dropIndex('parent_records_student_primary_idx');
            $table->dropIndex('parent_records_guardian_active_idx');
            $table->dropColumn([
                'relationship_type', 'is_primary_contact', 'receives_digest',
                'can_view_academics', 'can_view_attendance', 'active_from', 'active_until',
            ]);
        });
    }
};
