<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\StaffDepartment;
use App\Models\StaffProfile;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\Schema;

class PageController extends Controller
{
    public function home()
    {
        return view('livewire.site.home');
    }

    public function about()
    {
        return view('livewire.site.about');
    }

    public function academics()
    {
        return view('livewire.site.academics');
    }

    public function whyElites()
    {
        return view('livewire.site.why-elites');
    }

    public function contact()
    {
        return view('livewire.site.contact');
    }

    public function admission()
    {
        return view('livewire.site.admission');
    }

    public function gallery()
    {
        return view('livewire.site.gallery');
    }

    public function team()
    {
        $school = $this->resolveDirectorySchool();
        $departments = collect();

        if ($school && Schema::hasTable('staff_departments') && Schema::hasTable('staff_profiles')) {
            $departments = StaffDepartment::query()
                ->where('school_id', $school->id)
                ->where('is_active', true)
                ->whereHas('staffProfiles', fn ($query) => $query->publiclyVisible())
                ->with(['staffProfiles' => fn ($query) => $query
                    ->publiclyVisible()
                    ->with('user')
                    ->orderBy('display_order')
                    ->orderBy('id')])
                ->orderBy('display_order')
                ->orderBy('name')
                ->get();
        }

        return view('livewire.site.team', compact('departments'));
    }

    public function staffProfile(int $staffProfile)
    {
        abort_unless(Schema::hasTable('staff_profiles'), 404);

        $school = $this->resolveDirectorySchool();
        abort_unless($school, 404);

        $profile = StaffProfile::query()
            ->publiclyVisible()
            ->where('school_id', $school->id)
            ->with(['user', 'department'])
            ->findOrFail($staffProfile);

        return view('livewire.site.staff-profile', compact('profile'));
    }

    private function resolveDirectorySchool(): ?School
    {
        $schoolId = request()->query('school_id');
        if (is_numeric($schoolId)) {
            $school = School::query()->find((int) $schoolId);
            if ($school) {
                request()->session()->put('public_school_id', $school->id);

                return $school;
            }
        }

        $sessionSchoolId = request()->session()->get('public_school_id');
        if ($sessionSchoolId) {
            $school = School::query()->find((int) $sessionSchoolId);
            if ($school) {
                return $school;
            }
        }

        return SiteSettings::resolveSchool();
    }

    // Add more as needed...
}
