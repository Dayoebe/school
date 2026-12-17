<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $addedPrimaryContact = ! Schema::hasColumn('parent_records', 'is_primary_contact');
        $addedVerifiedAt = ! Schema::hasColumn('parent_records', 'verified_at');

        Schema::table('parent_records', function (Blueprint $table): void {
            if (! Schema::hasColumn('parent_records', 'relationship_type')) {
                $table->string('relationship_type', 40)->default('guardian');
            }
            if (! Schema::hasColumn('parent_records', 'is_primary_contact')) {
                $table->boolean('is_primary_contact')->default(false);
            }
            if (! Schema::hasColumn('parent_records', 'receives_digest')) {
                $table->boolean('receives_digest')->default(false);
            }
            if (! Schema::hasColumn('parent_records', 'can_view_academics')) {
                $table->boolean('can_view_academics')->default(true);
            }
            if (! Schema::hasColumn('parent_records', 'can_view_attendance')) {
                $table->boolean('can_view_attendance')->default(true);
            }
            if (! Schema::hasColumn('parent_records', 'can_view_portfolio')) {
                $table->boolean('can_view_portfolio')->default(true);
            }
            if (! Schema::hasColumn('parent_records', 'can_view_growth_timeline')) {
                $table->boolean('can_view_growth_timeline')->default(true);
            }
            if (! Schema::hasColumn('parent_records', 'can_consent_events')) {
                $table->boolean('can_consent_events')->default(false);
            }
            if (! Schema::hasColumn('parent_records', 'can_consent_memory_book')) {
                $table->boolean('can_consent_memory_book')->default(false);
            }
            if (! Schema::hasColumn('parent_records', 'active_from')) {
                $table->date('active_from')->nullable();
            }
            if (! Schema::hasColumn('parent_records', 'active_until')) {
                $table->date('active_until')->nullable();
            }
            if (! Schema::hasColumn('parent_records', 'verified_at')) {
                $table->timestamp('verified_at')->nullable();
            }
            if (! Schema::hasColumn('parent_records', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        if ($addedPrimaryContact) {
            foreach (DB::table('parent_records')
                ->select('student_id', DB::raw('MIN(id) as primary_id'))
                ->whereNotExists(function ($query): void {
                    $query->selectRaw('1')
                        ->from('parent_records as existing_primary')
                        ->whereColumn('existing_primary.student_id', 'parent_records.student_id')
                        ->where('existing_primary.is_primary_contact', true);
                })
                ->groupBy('student_id')
                ->get() as $row) {
                DB::table('parent_records')
                    ->where('id', $row->primary_id)
                    ->update(['is_primary_contact' => true]);
            }
        }

        if ($addedVerifiedAt) {
            DB::table('parent_records')->whereNull('verified_at')->update([
                'verified_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
            ]);
        }
    }

    public function down(): void
    {
        // Keep the repaired authority data; dropping these columns could discard permissions.
    }
};
