<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\GalleryCategory;
use App\Models\School;
use App\Models\StaffProfile;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function openLearning()
    {
        return view('pages.open-learning');
    }

    public function home()
    {
        $clubs = $this->publicContent(
            fn () => $this->publicClubs()->limit(6)->get(),
            collect()
        );
        $statistics = $this->publicContent(function (): array {
            $schoolId = $this->publicSchool()?->id ?? 0;

            return [
                'students' => User::query()->where('school_id', $schoolId)->role('student')->count(),
                'teachers' => User::query()->where('school_id', $schoolId)->role('teacher')->count(),
                'clubs' => $this->publicClubs()->count(),
            ];
        }, ['students' => 0, 'teachers' => 0, 'clubs' => 0]);

        return view('livewire.site.home', compact('clubs', 'statistics'));
    }

    public function about()
    {
        $administrators = $this->publicContent(
            fn () => $this->publicStaff()
                ->whereHas('department', fn ($query) => $query->where('category', 'management'))
                ->get(),
            collect()
        );

        return view('livewire.site.about', compact('administrators'));
    }

    public function academics()
    {
        $clubs = $this->publicContent(
            fn () => $this->publicClubs()->get(),
            collect()
        );

        return view('livewire.site.academics', compact('clubs'));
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
        $eventAlbums = $this->publicContent(function () {
            $school = $this->publicSchool();

            return GalleryCategory::query()
                ->withoutGlobalScope('school')
                ->where('school_id', $school?->id ?? 0)
                ->where('is_active', true)
                ->whereHas('items', fn ($query) => $query->withoutGlobalScope('school')->where('is_active', true))
                ->with(['items' => fn ($query) => $query
                    ->withoutGlobalScope('school')
                    ->where('is_active', true)
                    ->orderByDesc('is_featured')
                    ->orderBy('sort_order')
                    ->orderByDesc('taken_on')])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        }, collect());

        return view('livewire.site.gallery', compact('eventAlbums'));
    }

    public function faceOfTheWeek()
    {
        return view('pages.face-of-the-week');
    }

    public function prospectus()
    {
        return view('livewire.site.prospectus');
    }

    public function team()
    {
        $profiles = $this->publicContent(fn () => $this->publicStaff()->get(), collect());
        $staffSlugs = $this->staffProfileSlugs($profiles);
        $staff = $profiles->groupBy(fn ($profile) => $profile->department?->name ?: 'Other Staff');

        return view('livewire.site.team', compact('staff', 'staffSlugs'));
    }

    public function staffProfile(string $staffName)
    {
        $school = $this->publicSchool();
        $profiles = $this->publicContent(fn () => $this->publicStaff()->get(), collect());

        if (ctype_digit($staffName)) {
            $legacyProfile = $profiles->firstWhere('id', (int) $staffName);
            abort_unless($school && $legacyProfile, 404);

            return redirect()->route('team.show', [
                'staffName' => $this->staffProfileSlugs($profiles)->get($legacyProfile->id),
                'school_id' => $legacyProfile->school_id,
            ]);
        }

        $profileId = $this->staffProfileSlugs($profiles)->search($staffName);
        abort_unless($school && $profileId !== false, 404);

        $staffProfile = $profiles->firstWhere('id', $profileId);
        abort_unless($school && $staffProfile->school_id === $school->id && $staffProfile->is_public, 404);
        $staffProfile->load(['user', 'department', 'school']);

        return view('livewire.site.staff-profile', compact('staffProfile'));
    }

    protected function staffProfileSlugs(Collection $profiles): Collection
    {
        $usedSlugs = [];

        return $profiles->mapWithKeys(function (StaffProfile $profile) use (&$usedSlugs): array {
            $baseSlug = Str::slug($profile->user->name) ?: 'staff';
            $slug = $baseSlug;
            $suffix = 2;

            while (isset($usedSlugs[$slug])) {
                $slug = $baseSlug.'-'.$suffix++;
            }

            $usedSlugs[$slug] = true;

            return [$profile->id => $slug];
        });
    }

    protected function publicStaff()
    {
        $school = $this->publicSchool();

        return StaffProfile::query()->with(['user', 'department'])->where('school_id', $school?->id ?? 0)
            ->where('is_public', true)->whereHas('user', fn ($query) => $query->whereNull('deleted_at'))
            ->orderBy('display_order')->orderBy('job_title');
    }

    protected function publicSchool(): ?School
    {
        return SiteSettings::resolveSchool(request())
            ?? School::query()->where('name', config('app.name'))->first()
            ?? School::query()->latest('id')->first();
    }

    protected function publicClubs()
    {
        $school = $this->publicSchool();

        return Club::query()
            ->withoutGlobalScope('school')
            ->where('school_id', $school?->id ?? 0)
            ->where('is_active', true)
            ->orderByRaw('category is null, category')
            ->orderBy('name');
    }

    protected function publicContent(callable $query, mixed $fallback): mixed
    {
        try {
            return $query();
        } catch (QueryException $exception) {
            report($exception);

            return $fallback;
        }
    }
}
