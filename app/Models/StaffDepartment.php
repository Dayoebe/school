<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffDepartment extends Model
{
    use HasFactory;

    public const DEFAULTS = [
        ['name' => 'School Leadership', 'category' => 'leadership', 'description' => 'Principal, vice principals and other school leaders.', 'display_order' => 10],
        ['name' => 'Teaching', 'category' => 'teachers', 'description' => 'Classroom teachers, subject teachers and teaching assistants.', 'display_order' => 20],
        ['name' => 'Administration', 'category' => 'administration', 'description' => 'General administration, office operations and secretarial support.', 'display_order' => 30],
        ['name' => 'Admissions and Records', 'category' => 'admissions', 'description' => 'Admissions, enrolment and student records.', 'display_order' => 40],
        ['name' => 'ICT', 'category' => 'ict', 'description' => 'Information technology, systems and digital learning support.', 'display_order' => 50],
        ['name' => 'Accounts and Finance', 'category' => 'accounting', 'description' => 'Fees, accounts, payroll and financial administration.', 'display_order' => 60],
        ['name' => 'Guidance and Counselling', 'category' => 'student_support', 'description' => 'Student guidance, counselling and pastoral support.', 'display_order' => 70],
        ['name' => 'Library', 'category' => 'library', 'description' => 'Library, reading resources and learning materials.', 'display_order' => 80],
        ['name' => 'Laboratory', 'category' => 'laboratory', 'description' => 'Science laboratories and practical learning support.', 'display_order' => 90],
        ['name' => 'Health and Welfare', 'category' => 'health', 'description' => 'School clinic, first aid and student welfare.', 'display_order' => 100],
        ['name' => 'Sports and Co-curricular', 'category' => 'activities', 'description' => 'Sports, clubs and co-curricular activities.', 'display_order' => 110],
        ['name' => 'Transport', 'category' => 'transport', 'description' => 'School transport, drivers and bus assistants.', 'display_order' => 120],
        ['name' => 'Facilities and Maintenance', 'category' => 'facilities', 'description' => 'Buildings, grounds, cleaning and maintenance.', 'display_order' => 130],
        ['name' => 'Security', 'category' => 'security', 'description' => 'Campus security and access control.', 'display_order' => 140],
        ['name' => 'Catering', 'category' => 'catering', 'description' => 'Kitchen, meals and food-service operations.', 'display_order' => 150],
        ['name' => 'Other Support Staff', 'category' => 'other', 'description' => 'Other school support and operational roles.', 'display_order' => 160],
    ];

    protected $fillable = ['school_id', 'name', 'category', 'description', 'display_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public static function ensureDefaultsForSchool(int $schoolId): void
    {
        if ($schoolId < 1) {
            return;
        }

        $now = now();
        $rows = array_map(
            fn (array $department): array => [
                'school_id' => $schoolId,
                ...$department,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            self::DEFAULTS
        );

        self::query()->insertOrIgnore($rows);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function staffProfiles(): HasMany
    {
        return $this->hasMany(StaffProfile::class);
    }
}
