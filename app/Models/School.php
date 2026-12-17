<?php

namespace App\Models;

use App\Services\CloudinaryImageStorage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class School extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (School $school): void {
            StaffDepartment::ensureDefaultsForSchool((int) $school->getKey());
        });
    }

    protected $fillable = [
        'name',
        'address',
        'code',
        'initials',
        'phone',
        'email',
        'logo_path',
        'academic_year_id',
        'semester_id',
    ];

    public function getLogoUrlAttribute()
    {
        return app(CloudinaryImageStorage::class)->url($this->logo_path)
            ?: asset(config('app.logo'));
    }

    /**
     * Get all the class groups in the school.
     */
    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }

    /**
     * Get all of the users for the School.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function staffDepartments(): HasMany
    {
        return $this->hasMany(StaffDepartment::class);
    }

    /**
     * Get all of the MyClasses for the School.
     */
    public function myClasses(): HasManyThrough
    {
        return $this->hasManyThrough(MyClass::class, ClassGroup::class);
    }

    /**
     * Get the AcademicYears for the School.
     */
    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    /**
     * Get the academicYear associated with the School.
     */
    public function academicYear(): HasOne
    {
        return $this->hasOne(AcademicYear::class, 'id', 'academic_year_id');
    }

    /**
     * Get the semester associated with the School.
     */
    public function semester(): HasOne
    {
        return $this->hasOne(Semester::class, 'id', 'semester_id');
    }

    public function birthdaySetting(): HasOne
    {
        return $this->hasOne(BirthdaySetting::class);
    }
}
