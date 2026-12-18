<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\GalleryCategory;
use App\Models\GalleryItem;
use App\Models\School;
use App\Models\SchoolEvent;
use App\Models\StaffProfile;
use App\Models\User;
use App\Support\PublicSeo;
use App\Support\SiteSettings;
use Illuminate\Database\QueryException;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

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
        $schoolId = $this->publicSchool()?->id ?? 0;
        $statistics = $this->publicContent(function (): array {
            $schoolId = $this->publicSchool()?->id ?? 0;

            return [
                'students' => User::query()->where('school_id', $schoolId)->where('locked', false)->role('student')->count(),
                'staff' => StaffProfile::query()->where('school_id', $schoolId)->where('is_public', true)
                    ->whereHas('user', fn ($query) => $query->where('locked', false)->whereNull('deleted_at'))
                    ->count(),
                'clubs' => $this->publicClubs()->count(),
            ];
        }, ['students' => 0, 'staff' => 0, 'clubs' => 0]);
        $upcomingEvents = $this->publicContent(
            fn () => SchoolEvent::query()->where('school_id', $schoolId)
                ->published()
                ->where('starts_at', '>=', now())
                ->orderBy('starts_at')
                ->limit(3)
                ->get(),
            collect()
        );

        return view('livewire.site.home', compact('clubs', 'statistics', 'upcomingEvents'));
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
        $schoolId = $this->publicSchool()?->id ?? 0;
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
        $galleryItems = $this->publicContent(
            fn () => GalleryItem::query()->withoutGlobalScope('school')
                ->with(['category:id,name,slug,color,is_active', 'school:id,name'])
                ->where('school_id', $schoolId)
                ->where('is_active', true)
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->latest()
                ->limit(120)
                ->get()
                ->map(fn (GalleryItem $item): array => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'caption' => $item->caption ?: 'Moments from student life and learning.',
                    'url' => GalleryItem::transformUrl($item->media_url, 'c_fill,g_auto,f_auto,q_auto,w_900,h_620'),
                    'full_url' => GalleryItem::transformUrl($item->media_url, 'c_limit,f_auto,q_auto,w_1800,h_1200'),
                    'category' => $item->category?->name ?? 'General',
                    'category_slug' => $item->category?->slug ?? 'general',
                    'color' => $item->category?->color ?? 'slate',
                    'school' => $item->school?->name,
                    'featured' => (bool) $item->is_featured,
                    'date' => $item->taken_on?->format('M d, Y') ?: $item->created_at?->format('M d, Y'),
                ])
                ->values(),
            collect()
        );

        return view('livewire.site.gallery', compact('eventAlbums', 'galleryItems'));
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
        $staffSlugs = PublicSeo::staffSlugMap($profiles);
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
                'staffName' => PublicSeo::staffSlugMap($profiles)->get($legacyProfile->id),
                'school_id' => $legacyProfile->school_id,
            ]);
        }

        $staffSlugs = PublicSeo::staffSlugMap($profiles);
        $profileId = $staffSlugs->search($staffName);
        abort_unless($school && $profileId !== false, 404);

        $staffProfile = $profiles->firstWhere('id', $profileId);
        abort_unless($school && $staffProfile->school_id === $school->id && $staffProfile->is_public, 404);
        $staffProfile->load(['user', 'department', 'school']);
        $staffSlug = $staffSlugs->get($staffProfile->id);

        return view('livewire.site.staff-profile', compact('staffProfile', 'staffSlug'));
    }

    protected function publicStaff()
    {
        $school = $this->publicSchool();

        return StaffProfile::query()->with(['user', 'department'])->where('school_id', $school?->id ?? 0)
            ->where('is_public', true)->whereHas('user', fn ($query) => $query->where('locked', false)->whereNull('deleted_at'))
            ->orderBy('display_order')->orderBy('job_title')->orderBy('id');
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
        } catch (QueryException|RoleDoesNotExist $exception) {
            report($exception);

            return $fallback;
        }
    }
}
