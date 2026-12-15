<?php

namespace App\Services\PersonalisedLearning;

use App\Models\PersonalisedLearning\Pathway;
use App\Models\PersonalisedLearning\Programme;
use App\Models\User;
use App\Services\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProgrammeService
{
    public const DEFAULT_PATHWAYS = [
        [
            'name' => 'Academic Reinforcement',
            'slug' => 'academic-reinforcement',
            'description' => 'Additional academic support, revision, catch-up learning and examination preparation.',
            'icon' => 'fas fa-book-open-reader',
            'colour' => 'blue',
        ],
        [
            'name' => 'Enrichment and Advanced Learning',
            'slug' => 'enrichment-and-advanced-learning',
            'description' => 'Extended learning opportunities, advanced subjects and skills beyond the conventional curriculum.',
            'icon' => 'fas fa-rocket',
            'colour' => 'violet',
        ],
        [
            'name' => 'Individual Learning Support',
            'slug' => 'individual-learning-support',
            'description' => 'Differentiated instruction, structured guidance and additional support without diagnostic labels.',
            'icon' => 'fas fa-hands-holding-child',
            'colour' => 'emerald',
        ],
    ];

    public function ensureDefaultPathways(User $actor): void
    {
        DB::transaction(function () use ($actor): void {
            foreach (self::DEFAULT_PATHWAYS as $index => $pathway) {
                Pathway::query()->withoutGlobalScopes()->firstOrCreate(
                    ['school_id' => $actor->school_id, 'slug' => $pathway['slug']],
                    [...$pathway, 'sort_order' => ($index + 1) * 10, 'created_by' => $actor->id, 'updated_by' => $actor->id],
                );
            }
        });
    }

    public function savePathway(User $actor, array $data, ?Pathway $pathway = null): Pathway
    {
        return DB::transaction(function () use ($actor, $data, $pathway): Pathway {
            $pathway ??= new Pathway(['school_id' => $actor->school_id, 'created_by' => $actor->id]);
            $old = $pathway->exists ? $pathway->only(['name', 'description', 'icon', 'colour', 'is_active']) : null;
            $slug = $this->uniqueSlug(Pathway::class, (int) $actor->school_id, (string) $data['name'], $pathway->id);
            $pathway->fill([
                'name' => trim($data['name']),
                'slug' => $slug,
                'description' => trim($data['description'] ?? '') ?: null,
                'icon' => $data['icon'] ?? 'fas fa-route',
                'colour' => $data['colour'] ?? 'violet',
                'is_active' => (bool) ($data['is_active'] ?? true),
                'updated_by' => $actor->id,
            ])->save();

            app(AuditTrail::class)->record(
                (int) $actor->school_id,
                'personalised_learning',
                $old ? 'pl.pathway_updated' : 'pl.pathway_created',
                ($old ? 'Updated' : 'Created').' a personalised learning pathway.',
                $pathway,
                $old,
                $pathway->only(['name', 'description', 'icon', 'colour', 'is_active']),
                actor: $actor,
                subjectLabel: $pathway->name,
            );

            return $pathway->fresh();
        });
    }

    public function saveProgramme(User $actor, array $data, ?Programme $programme = null): Programme
    {
        return DB::transaction(function () use ($actor, $data, $programme): Programme {
            $programme ??= new Programme(['school_id' => $actor->school_id, 'created_by' => $actor->id]);
            $old = $programme->exists ? $programme->only(['name', 'status', 'pricing_type', 'price', 'capacity']) : null;
            $programme->fill([
                'code' => Str::upper(trim($data['code'])),
                'name' => trim($data['name']),
                'slug' => $this->uniqueSlug(Programme::class, (int) $actor->school_id, (string) $data['name'], $programme->id),
                'summary' => trim($data['summary'] ?? '') ?: null,
                'description' => trim($data['description']),
                'requirements' => trim($data['requirements'] ?? '') ?: null,
                'expected_outcomes' => trim($data['expected_outcomes'] ?? '') ?: null,
                'delivery_methods' => array_values(array_unique($data['delivery_methods'] ?? [])),
                'pricing_type' => $data['pricing_type'],
                'price' => $data['pricing_type'] === 'free' ? null : $data['price'],
                'currency' => 'NGN',
                'capacity' => filled($data['capacity'] ?? null) ? (int) $data['capacity'] : null,
                'enrolment_opens_at' => $data['enrolment_opens_at'] ?: null,
                'enrolment_closes_at' => $data['enrolment_closes_at'] ?: null,
                'requires_parent_consent' => (bool) $data['requires_parent_consent'],
                'requires_coordinator_approval' => (bool) $data['requires_coordinator_approval'],
                'requires_admin_approval' => (bool) $data['requires_admin_approval'],
                'requires_financial_clearance' => $data['pricing_type'] !== 'free' && (bool) $data['requires_financial_clearance'],
                'updated_by' => $actor->id,
            ])->save();

            $programme->pathways()->sync($data['pathway_ids']);
            $programme->targetClasses()->sync($data['class_ids'] ?? []);
            $coordinators = collect($data['coordinator_ids'] ?? [])->mapWithKeys(fn ($id) => [(int) $id => [
                'assigned_by' => $actor->id,
                'assigned_at' => now(),
            ]])->all();
            $programme->coordinators()->sync($coordinators);

            app(AuditTrail::class)->record(
                (int) $actor->school_id,
                'personalised_learning',
                $old ? 'pl.programme_updated' : 'pl.programme_created',
                ($old ? 'Updated' : 'Created').' a personalised learning programme.',
                $programme,
                $old,
                $programme->only(['name', 'status', 'pricing_type', 'price', 'capacity']),
                metadata: [
                    'pathway_ids' => array_map('intval', $data['pathway_ids']),
                    'class_ids' => array_map('intval', $data['class_ids'] ?? []),
                    'coordinator_ids' => array_map('intval', $data['coordinator_ids'] ?? []),
                ],
                actor: $actor,
                subjectLabel: $programme->name,
            );

            return $programme->fresh(['pathways', 'targetClasses', 'coordinators']);
        });
    }

    public function changeStatus(User $actor, Programme $programme, string $status): Programme
    {
        return DB::transaction(function () use ($actor, $programme, $status): Programme {
            $locked = Programme::query()->lockForUpdate()->findOrFail($programme->id);
            $oldStatus = $locked->status;
            $locked->update([
                'status' => $status,
                'published_at' => $status === 'active' ? ($locked->published_at ?? now()) : $locked->published_at,
                'archived_at' => $status === 'archived' ? now() : null,
                'updated_by' => $actor->id,
            ]);

            app(AuditTrail::class)->record(
                (int) $actor->school_id,
                'personalised_learning',
                'pl.programme_status_changed',
                'Changed a personalised learning programme status.',
                $locked,
                ['status' => $oldStatus],
                ['status' => $status],
                actor: $actor,
                subjectLabel: $locked->name,
            );

            return $locked->fresh();
        });
    }

    private function uniqueSlug(string $modelClass, int $schoolId, string $name, ?int $ignoreId): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        $suffix = 2;
        while ($modelClass::query()->withoutGlobalScopes()->where('school_id', $schoolId)->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->withTrashed()->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
