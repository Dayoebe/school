# Elite Database Migration Notes

Last updated: 2026-12-03

## Current verified baseline

- Connection driver: MySQL/MariaDB.
- All migrations in the Elite repository report `Ran`.
- Operational counts observed read-only: 365 users, 230 student records, 4,407 results, 186 term reports, 22 parent records, 3 fee invoices and one admission registration.
- The existing pre-migration recovery artifact from the earlier delivery is `storage/app/database-backups/elites-before-migrate-20261123-145414.sql`. It is historical evidence, not a substitute for a new backup before future migrations.

## Assessment schema invariant

The `results` table must retain:

- `ca1_score` — maximum 10
- `ca2_score` — maximum 10
- `ca3_score` — maximum 10
- `ca4_score` — maximum 10
- `exam_score` — maximum 60
- `total_score` — maximum 100

Never apply WaterSpring's `2026_11_05_000000_change_result_assessment_structure.php` to Elite. Never rename, merge, drop or reinterpret CA3/CA4. Existing results and historical reports must remain numerically unchanged.

## Migration design rules

1. Use new Elite-specific incremental migrations; never replay WaterSpring history.
2. Inspect `Schema::hasTable` / `hasColumn` where deployments may have drifted.
3. Prefer nullable or safe-default additions, backfill in bounded batches, then enforce constraints in a later release.
4. Scope all new domain records to a school directly or through a non-ambiguous foreign key.
5. Define indexes for school/status/date lookup paths and idempotency keys for deliveries/webhooks.
6. Preserve existing foreign keys and soft-delete behavior.
7. Make rollback non-destructive where possible. A rollback must not delete pre-existing school data.
8. Never run `migrate:fresh`, `db:wipe`, `RefreshDatabase`, destructive seeders or unrestricted drops against `elites`.

## Planned migration groups

| Group | Additive schema | Data treatment |
|---|---|---|
| Foundation | jobs, health actions, audit events, optional middleware support fields | No business-data backfill required |
| Assignments | assignments, questions, submissions, answers, delivery tracking | Starts empty; links existing classes/subjects/users |
| Admissions | documents, interviews, internal notes, offer/fee confirmation | Preserve and link existing `admission_registrations` |
| Community | staff departments/profiles, resources/loans, events/responses, content reviews | Starts empty; no WaterSpring rows copied |
| Family | expanded guardian relation metadata, appointments, digest settings/deliveries | Migrate existing 22 parent records without breaking links |
| Finance | fee approval fields, payment attempts/transactions/reconciliation | Existing invoices remain valid; no synthetic payments |
| Recognition | recognitions, birthday settings/deliveries | Defaults private/disabled where consent is absent |
| Memory book | consent, editions, entries | Requires explicit authority; no implicit consent backfill |
| Transport | routes, stops, assignments, pickup guardians, events/deliveries | Starts empty and disabled |

## Pre-migration procedure

1. Confirm the process/database target and Git commit.
2. Put the application into a controlled maintenance window if required.
3. Create a fresh independent SQL backup and record its size and SHA-256.
4. Verify the backup can be parsed/listed and preserve it outside the active database directory.
5. Run `artisan migrate:status` with `/usr/bin/php8.4`.
6. Review generated SQL/foreign-key effects and run migration tests against an isolated `_testing` database.
7. Apply only the reviewed batch with `--force --no-interaction`.
8. Re-run integrity checks, record counts, application smoke tests and representative CA1-CA4 result calculations.

## Created but not applied

`2026_12_03_150000_create_queue_jobs_table.php` is pending on the operational database. It:

- creates Laravel's `jobs` table only when absent;
- creates `failed_jobs` only when absent, preserving Elite's existing failed-job table;
- drops only `jobs` on rollback so failure history is not destroyed.

The migration passed against the isolated `testing` database. It has **not** been applied to `elites`. Create and verify a fresh operational backup before applying it.

`2026_12_03_160000_create_assignments_and_structured_questions.php` is also pending on the operational database. It creates only new tables:

- `assignments` and `assignment_recipients`;
- `assignment_questions`;
- `assignment_submissions` and `assignment_answers`;
- `assignment_notification_deliveries` for future idempotent delivery tracking.

It does not alter results, academic records, parent links or existing teaching data. Notifications default to disabled, attachments use private storage paths, and the teacher foreign key restricts deletion. The migration and complete assignment workflow passed in the isolated `testing` database; nothing was applied to operational `elites`.

`2026_12_03_170000_expand_admission_pipeline.php` is pending on the operational database. It:

- adds nullable offer, acceptance and enrolled-parent references to existing `admission_registrations`;
- creates private document, interview, append-only internal-note and immutable fee-confirmation tables;
- registers any existing legacy `document_path` as a legacy public document without moving, deleting or rewriting the original file or columns;
- leaves all existing admission statuses and records unchanged.

New submissions use private local storage. The migration and lifecycle tests passed only against the isolated `testing` database. Review the one existing operational admission and create a fresh verified backup before applying it.

`2026_12_04_100000_create_staff_directory_tables.php` is pending on the operational database. It:

- creates new `staff_departments` and `staff_profiles` tables scoped directly to a school;
- links profiles to existing users instead of creating or rewriting staff accounts;
- defaults every profile to private and every new department to active;
- starts empty and performs no role, user or profile backfill;
- removes only the two new empty-module tables on rollback.

The management and public-visibility paths passed against the isolated `testing` database. Before applying it operationally, create a fresh verified backup, sync the permission matrix, create departments, then review each profile before enabling public visibility.

`2026_12_04_110000_create_school_resources_tables.php` is pending on the operational database. It:

- creates new school-scoped resource and loan tables without altering existing media, fee or user records;
- stores the school directly on both resource and loan rows for explicit tenant filtering;
- preserves issued/received-by history with nullable operator references and restricts hard deletion of referenced resources or borrowers;
- soft-archives resources while retaining completed loan records;
- starts empty and does not fabricate or import inventory.

The stock, issue, return, school-scope and archival paths passed against the isolated `testing` database. Back up and review the pending migration set before operational application, then sync permissions and enter only physically verified resources.

`2026_12_04_120000_create_school_events_tables.php` is pending on the operational database. It:

- adds explicit event-consent authority and verification metadata to existing parent-child links, backfilling only verification time for existing administrator-created links and leaving consent authority off;
- creates school-scoped events, class targets, student-record responses and append-only response history;
- starts with no event rows and does not copy WaterSpring data;
- creates no reminder-delivery table and enables no queue, mail or scheduler work;
- retains responses and cancellation reasons through the application lifecycle; rollback removes the new module tables and consent metadata, so prefer retaining collected data over rolling back after use.

The event lifecycle passed against the isolated `testing` database. Before operational application, create a verified backup, review guardian consent delegates, sync permissions, and publish only reviewed Elite events.

`2026_12_04_130000_create_content_reviews_and_govern_gallery.php` is pending on the operational database. It:

- creates school-scoped, polymorphic, versioned content-review records;
- adds gallery review status and soft archival;
- preserves existing gallery visibility by marking existing/default rows approved, while the application explicitly creates all new or edited items as drafts;
- does not fabricate, import, approve or publish new gallery content.

Before applying it operationally, back up the database, review current active gallery rows, sync the `moderate community content` permission, and assign at least two separate authorized users where gallery submissions require independent decisions.

`2026_12_04_140000_expand_guardian_relationship_authority.php` is pending on the operational database. It:

- expands existing `parent_records` with relationship, primary-contact, digest, academic/attendance and active-date metadata;
- preserves every existing relationship and deterministically selects the oldest link per student as primary;
- does not create, merge or delete parent/student accounts;
- keeps existing portfolio, growth, event-consent and verification fields from earlier additive migrations.

Before application, back up and review students with multiple current links. After migration, review each primary contact and authority flag with the school; deactivation is available when a relationship should stop without erasing history.

## Broad feature-parity migrations

The current branch adds 36 migrations named `2026_12_15_*.php`. They cover school houses and Dojo, clubs, timetable enhancements, CBT imports and integrity, fee catalogues and payment ledgers, appointments, transport/pickup, recognitions, birthdays, parent digests, memory books, operations/audit, library borrowing, and personalised learning. The full set migrated successfully under the isolated feature test database.

These migrations have **not** been applied to the operational database. Before any operational run:

1. Review every migration's `up()` and `down()` behavior against the actual Elite schema; the set includes both new tables and additive alterations/backfills.
2. Confirm current permission names and the Elite four-part assessment invariant (CA1-CA4 each 0-10, exam 0-60).
3. Make and verify a fresh database backup, then test the exact reviewed batch against a production-like copy.
4. Apply only during an approved maintenance window, and verify school scoping, counts, payment/audit state, and representative result calculations afterward.

`2026_12_15_090050_create_elite_school_house_tables.php` creates only the House-specific tables because Elite already has intervention tables. The Dojo migration uses a short explicit index name to remain under MySQL's identifier limit. Do not copy WaterSpring records or run these migrations against a live database as part of routine feature acceptance.
