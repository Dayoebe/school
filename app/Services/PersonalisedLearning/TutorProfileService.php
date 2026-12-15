<?php

namespace App\Services\PersonalisedLearning;

use App\Models\PersonalisedLearning\Pathway;
use App\Models\PersonalisedLearning\Programme;
use App\Models\PersonalisedLearning\TutorProfile;
use App\Models\Subject;
use App\Models\User;
use App\Services\AuditTrail;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TutorProfileService
{
    public function save(User $actor, User $tutorUser, array $data, ?TutorProfile $profile = null): TutorProfile
    {
        return DB::transaction(function () use ($actor, $tutorUser, $data, $profile): TutorProfile {
            if (! $actor->school_id || (int) $actor->school_id !== (int) $tutorUser->school_id) {
                throw new AuthorizationException('The tutor account must belong to your school.');
            }
            $type = $data['tutor_type'];
            if ($type === 'external' && ! $tutorUser->hasRole('external-tutor')) {
                throw ValidationException::withMessages(['tutorUserId' => 'Select an account with the restricted external-tutor role.']);
            }
            if ($type === 'internal' && ! $tutorUser->hasAnyRole(['teacher', 'principal', 'admin', 'super-admin', 'super_admin'])) {
                throw ValidationException::withMessages(['tutorUserId' => 'Internal tutors must use an existing staff or teacher account.']);
            }
            $profile ??= TutorProfile::query()->withoutGlobalScopes()->firstOrNew(['user_id' => $tutorUser->id], ['school_id' => $actor->school_id, 'created_by' => $actor->id]);
            if ($profile->exists && (int) $profile->school_id !== (int) $actor->school_id) {
                throw new AuthorizationException('This tutor profile belongs to another school.');
            }
            if ($profile->exists && (int) $profile->user_id !== (int) $tutorUser->id) {
                throw new AuthorizationException('A tutor profile cannot be moved to another account.');
            }
            $subjectIds = collect($data['subject_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
            $pathwayIds = collect($data['pathway_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
            $programmeIds = collect($data['programme_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
            if (Subject::query()->where('school_id', $actor->school_id)->whereIn('id', $subjectIds)->count() !== $subjectIds->count()
                || Pathway::query()->withoutGlobalScopes()->where('school_id', $actor->school_id)->whereIn('id', $pathwayIds)->count() !== $pathwayIds->count()
                || Programme::query()->withoutGlobalScopes()->where('school_id', $actor->school_id)->whereIn('id', $programmeIds)->count() !== $programmeIds->count()) {
                throw ValidationException::withMessages(['tutorUserId' => 'Tutor subjects, pathways and programmes must belong to this school.']);
            }
            $typeChanged = $profile->exists && $profile->tutor_type !== $type;
            $profile->fill([
                'tutor_type' => $type,
                'qualifications' => trim($data['qualifications'] ?? '') ?: null,
                'teaching_experience_years' => (int) $data['teaching_experience_years'],
                'specialisations' => trim($data['specialisations'] ?? '') ?: null,
                'availability' => $data['availability'] ?? [],
                'student_capacity' => (int) $data['student_capacity'],
                'is_active' => (bool) $data['is_active'],
                'updated_by' => $actor->id,
            ]);
            if (! $profile->exists || $typeChanged) {
                $profile->verification_status = $type === 'internal' ? 'verified' : 'pending';
                $profile->verified_by = $type === 'internal' ? $actor->id : null;
                $profile->verified_at = $type === 'internal' ? now() : null;
            }
            $profile->save();
            $profile->subjects()->sync($subjectIds);
            $profile->pathways()->sync($pathwayIds);
            $profile->programmes()->sync($type === 'external' ? $programmeIds : []);
            app(AuditTrail::class)->record((int) $profile->school_id, 'personalised_learning', 'pl.tutor_profile_saved', 'Created or updated a personalised learning tutor profile.', $profile, metadata: ['tutor_type' => $type], actor: $actor, subjectLabel: $tutorUser->name);

            return $profile->fresh(['user', 'subjects', 'pathways', 'programmes']);
        });
    }

    public function verify(User $actor, TutorProfile $profile, string $decision, ?string $notes): TutorProfile
    {
        return DB::transaction(function () use ($actor, $profile, $decision, $notes): TutorProfile {
            if (! in_array($decision, ['verified', 'rejected', 'suspended'], true)) {
                throw ValidationException::withMessages(['verificationDecision' => 'Select a valid verification decision.']);
            }
            $profile = TutorProfile::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($profile->id);
            if ((int) $profile->school_id !== (int) $actor->school_id) {
                throw new AuthorizationException('This tutor profile belongs to another school.');
            }
            if ($profile->tutor_type !== 'external') {
                throw ValidationException::withMessages(['verificationDecision' => 'Only external specialists require a verification decision.']);
            }
            $profile->update(['verification_status' => $decision, 'verified_by' => $actor->id, 'verified_at' => now(), 'verification_notes' => trim($notes ?? '') ?: null, 'is_active' => $decision === 'verified']);
            app(AuditTrail::class)->record((int) $profile->school_id, 'personalised_learning', 'pl.tutor_verification_changed', 'Changed an external tutor verification decision.', $profile, metadata: ['decision' => $decision], actor: $actor, subjectLabel: $profile->user?->name ?? 'Tutor profile #'.$profile->id);

            return $profile->fresh();
        });
    }
}
