<?php

namespace App\Services;

use App\Models\MediaAsset;
use App\Models\MemoryBookEntry;
use App\Models\ParentRecord;
use App\Models\PersonalisedLearning\Course;
use App\Models\User;
use App\Services\PersonalisedLearning\PersonalisedLearningAccessService;
use App\Support\ContentVisibility;

class MediaAccessService
{
    public function canDownload(?User $viewer, MediaAsset $asset): bool
    {
        if (! $this->canView($viewer, $asset)) {
            return false;
        }
        if ($asset->usage_area !== 'personalised_learning' || ! $viewer) {
            return true;
        }
        if ($viewer->id === $asset->uploaded_by || $viewer->canAny(['moderate community content', 'manage personalised learning resources'])) {
            return true;
        }

        return Course::query()->withoutGlobalScopes()
            ->whereHas('modules.lessons.activities', fn ($query) => $query->where('media_asset_id', $asset->id)->where('download_allowed', true))
            ->get()->contains(fn (Course $course) => app(PersonalisedLearningAccessService::class)->canViewCourse($viewer, $course));
    }

    public function canView(?User $viewer, MediaAsset $asset): bool
    {
        if ($asset->visibility === ContentVisibility::PUBLIC) {
            return $asset->publication_approved_at !== null;
        }
        if (! $viewer || ! $this->hasPortalAccess($viewer) || (int) $viewer->school_id !== (int) $asset->school_id) {
            return false;
        }
        if ($viewer->id === $asset->uploaded_by || $viewer->can('moderate community content')) {
            return true;
        }
        if ($asset->usage_area === 'personalised_learning') {
            $courses = Course::query()->withoutGlobalScopes()
                ->where('cover_media_asset_id', $asset->id)
                ->orWhereHas('modules.lessons.activities', fn ($query) => $query->where('media_asset_id', $asset->id))
                ->get();

            return $courses->contains(fn (Course $course) => app(PersonalisedLearningAccessService::class)->canViewCourse($viewer, $course));
        }
        if ($viewer->can('view memory book') && MemoryBookEntry::query()->where('media_asset_id', $asset->id)
            ->where('editorial_status', 'selected')->where('approval_status', 'approved')
            ->whereHas('edition', fn ($query) => $query->where('school_id', $viewer->school_id)->whereIn('status', ['published', 'archived']))->exists()) {
            return true;
        }
        if ($asset->usage_area === 'portfolio' && $viewer->can('manage student portfolio') && $asset->subject_user_id) {
            return app(StudentRecordAccessService::class)->canViewPortfolio($viewer, $asset->subjectUser);
        }
        if ($asset->usage_area === 'student_record_evidence' && $viewer->can('view student growth timeline') && $asset->subject_user_id) {
            return app(StudentRecordAccessService::class)->canViewTimeline($viewer, $asset->subjectUser);
        }
        if ($asset->visibility === ContentVisibility::SCHOOL) {
            return true;
        }
        if ($asset->subject_user_id && $viewer->id === $asset->subject_user_id) {
            return in_array($asset->visibility, [ContentVisibility::RECIPIENT, ContentVisibility::GUARDIANS], true);
        }
        if ($asset->visibility !== ContentVisibility::GUARDIANS || ! $asset->subject_user_id) {
            return false;
        }

        $links = ParentRecord::query()
            ->active()
            ->where('user_id', $viewer->id)
            ->where('student_id', $asset->subject_user_id)
            ->whereNotNull('verified_at');

        if ($asset->usage_area === 'portfolio') {
            $links->where('can_view_portfolio', true);
        }
        if ($asset->usage_area === 'student_record_evidence') {
            $links->where('can_view_growth_timeline', true);
        }

        return $links->exists();
    }

    private function hasPortalAccess(User $viewer): bool
    {
        if ($viewer->locked && ! $viewer->hasAnyRole(['super-admin', 'super_admin'])) {
            return false;
        }

        return ! $viewer->requires_password_change
            && ! $viewer->hasRole('applicant')
            && ! $viewer->accountApplication()->exists();
    }
}
