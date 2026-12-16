# Elite Upgrade Progress

Last updated: 2026-12-15
Branch: `feature/waterspring-feature-parity`

## Completed before this parity branch

- Structured syllabi and schemes of work.
- Behaviour reporting, student support and intervention alerts.
- Student growth timeline and private portfolio.
- Role-scoped ClassPilot and public Open Learning.
- School-scoped routes, policies, permission-matrix integration and supporting migrations.
- Focused teaching/learning regression suite.

These features were already present at baseline commit `e1173f2`; they were inspected, not re-copied.

## Completed in the current phase

- Confirmed both local project roots and preserved WaterSpring as read-only.
- Recorded Laravel, Livewire, PHP, Composer, npm, migration, route, schema and module differences.
- Confirmed all Elite migrations are applied and recorded read-only operational counts.
- Confirmed Elite's 10/10/10/10/60 assessment structure in schema and score-validation paths.
- Created the required audit, migration, deployment and progress documentation.
- Corrected ClassPilot's parent-facing published-result context, which previously omitted CA3 and CA4.
- Centralized Elite's ordered CA field list on the `Result` model and retained legitimate zero scores.
- Added regression coverage for the exact CA1-CA4 field order and 10/10/10/10/60 total calculation.

## Verification for the current implementation slice

- Full available automated suite: **4 passed, 22 assertions** using `DB_DATABASE=testing`.
- PHP syntax checks: passed for all changed PHP files.
- Laravel Pint check: passed for all changed PHP files.
- `git diff --check`: passed.
- Route enumeration: passed.
- Blade view cache compilation: passed.
- Vite production build: passed; it emitted only a stale Browserslist-data advisory.
- WaterSpring Git status remained clean.
- No operational migrations or data writes were performed.

## Operations foundation completed

- Added dependency-free `GET /health` liveness and coarse, secret-safe `GET /health/ready` readiness endpoints.
- Added database, scheduler-heartbeat and database-queue threshold checks plus the `ops:health` operator command.
- Added a one-minute scheduler heartbeat without enabling any unfinished reminder, payment or notification schedules.
- Added global CSP, clickjacking, MIME-sniffing, referrer and permissions headers.
- Added no-store browser caching controls for authenticated and authentication-related responses.
- Added an incremental, data-preserving migration for the `jobs` table; it also supplies `failed_jobs` only where that table is absent.
- Kept `QUEUE_CONNECTION=sync` as the default. Database queue execution requires an explicitly deployed worker and environment change.
- Deliberately deferred forced HTTPS until the production proxy/trust boundary can be verified.
- Deliberately deferred the WaterSpring operations dashboard because it references assignments, events, birthdays, staff and memory-book modules not yet present in Elite.

Current operational status is honestly **not ready** until the pending queue migration is backed up/reviewed/applied and the scheduler is running. Liveness remains healthy because it intentionally proves only that the PHP application can answer.

Operations-foundation verification:

- Full available suite: **9 passed, 62 assertions** against `DB_DATABASE=testing`.
- Healthy readiness, stale scheduler, failed queue job, secret-safe JSON and authentication cache-control paths are covered.
- New PHP/config/migration files pass Laravel Pint and syntax checks.
- Route enumeration, Blade compilation, schedule listing and `git diff --check` pass.
- The operational `ops:health` command currently exits non-zero with database OK, scheduler stale and queue storage missing, matching the unapplied migration/deployment state.
- WaterSpring remains clean and untouched.

## Teaching assignments core completed

- Added an additive, school/year/semester-scoped assignment schema for recipients, structured questions, submissions, answers and future delivery deduplication.
- Added a responsive Livewire assignment workspace for authorized teachers, students, parents and administrators.
- Restricted teacher publishing to assigned classes/subjects and assigned only current-year, eligible student records.
- Added multiple choice, multiple answer, true/false, fill-in, short-answer and essay questions, with automatic marking where an answer key is present and explicit teacher review otherwise.
- Stored assignment and submission files on Laravel's private local disk and checked record authorization before downloads.
- Added student submission, teacher feedback/grading, parent child-only visibility and recoverable soft archival.
- Registered assignment permissions in the central role matrix and replaced the old coming-soon menu entry.
- Kept assignment notifications disabled by default. Reminder scheduling and outbound mail remain gated on the pending database queue, supervised worker and mail acceptance.

Focused teaching verification:

- Current complete automated suite: **25 passed, 132 assertions** against `DB_DATABASE=testing`.
- Assignment workflow suite: **8 passed, 33 assertions**.
- Coverage includes schema availability, objective marking, authorized publishing, denied out-of-scope or tampered publishing, student isolation, automatic marking, essay grading, dedicated parent permission and linked-child-only parent visibility.
- The new migrations have been exercised only in the isolated testing database; they have not been applied to operational `elites`.

## Admissions lifecycle completed

- Expanded the existing admission record without replacing applications, status history, classes or student data.
- Added private supporting documents with school-scoped authorized downloads; new public-form uploads no longer use the public disk.
- Added append-only internal review notes and scheduled/completed interview records.
- Added a staged status lifecycle: pending, reviewed, interview scheduled, interviewed, offered, accepted, declined and enrolled.
- Added 64-character offer tokens stored only as SHA-256 hashes, constant-time token checks, expiry, throttled public acceptance and applicant-data protection for invalid links.
- Added immutable admission-fee confirmation before enrolment.
- Replaced the previous immediate approval and shared `12345678` password with random one-time student/parent credentials shown only to the authorized operator.
- Reused an existing same-school guardian account where appropriate, rejected cross-school/inactive-account collisions, and linked the guardian without overwriting an existing relationship.
- Kept automatic admission email disabled until database queue, worker and Elite mail acceptance are complete; the authorized dashboard exposes the secure offer link for approved manual delivery.

Focused admissions verification:

- Admissions workflow suite: **8 tests** covering **37 assertions** against `DB_DATABASE=testing`.
- Coverage includes additive schema, full review/interview/offer/acceptance/fee/enrolment flow, hashed-token privacy, random credentials, cross-school denial, append-only notes, school-scoped workspace results, private document authorization and private public-form uploads.
- The admissions migration has not been applied to operational `elites`.

## Staff directory completed

- Added school-scoped staff departments and profiles without copying WaterSpring rows or creating a second staff-account system.
- Directory profiles can link only existing same-school accounts with staff roles; profile editing cannot change the linked account, role, email, phone, password or other identity data.
- Public visibility defaults to off and must be enabled explicitly by an authorized manager.
- Public team queries exclude private profiles, inactive departments, locked accounts, soft-deleted accounts and profiles from another school.
- Public pages expose approved professional fields only; account email, phone and other private user data are not rendered.
- Added responsive dashboard management, public team and profile pages, role-matrix registration, navigation and SEO/sitemap metadata.
- The migration starts empty and has been exercised only against the isolated `testing` database.

Focused staff-directory verification:

- Staff-directory suite: **5 tests, 31 assertions** against `DB_DATABASE=testing`.
- Coverage includes additive schema/default privacy, same-school staff linking without identity mutation, immutable profile-account linkage, cross-school/non-staff denial, public filtering, locked/inactive-account filtering and unauthorized workspace denial.
- Current complete automated suite: **30 tests, 163 assertions** against `DB_DATABASE=testing`.

## School resources and loans completed

- Added school-scoped library, inventory and asset records with quantity, available stock, location, condition, acquisition and optional cost metadata.
- Added school-scoped loan records linked to existing users, with issuer, borrower, due date, receiver, return condition and retained notes.
- Stock issue and return operations use database transactions and row locks; excess issue, cross-school borrowers and repeated returns are rejected.
- Resource quantities cannot be reduced below active issued stock, and damaged/retired items are not offered for issue.
- Replaced permanent deletion with soft archival, blocked archival while any loan is active, and retained completed loan history after archival.
- Added separate read/manage permissions, dashboard navigation, responsive empty states and explicit overdue indicators.
- No reminder delivery or scheduled notification was enabled; those remain gated on the pending queue worker and mail acceptance.

Focused resource verification:

- Resource workflow suite: **7 tests, 43 assertions** against `DB_DATABASE=testing`.
- Coverage includes schema/defaults, creation, atomic issue, stock conservation, cross-school and excess-loan rejection, idempotent returns, history-preserving archival, tenant-scoped views and dedicated management authorization.
- Current complete automated suite: **37 tests, 206 assertions** against `DB_DATABASE=testing`.

## School events and guardian consent completed

- Added a school-scoped draft, publish, cancel and complete lifecycle; published records cannot be silently edited.
- Added optional class targeting and prepared one response record per active targeted student at publication time.
- Added a read-only monthly calendar that exposes only published events for the signed-in role and, for students and parents, their linked classes.
- Added a separate parent workspace that exposes only verified parent-child links in the same school.
- Added explicit per-child guardian consent authority. Existing links are verified for continuity but do not silently gain consent authority; authorized managers grant or revoke it in the existing assignment screen.
- Enforced response deadlines, emergency contacts, transactional capacity checks and waitlisting.
- Retained cancellation reasons, consent actors/timestamps and append-only response/attendance snapshots.
- Attendance cannot be recorded before the event starts. No reminder jobs, mail or scheduled delivery tables were enabled.

Focused event verification:

- Event workflow suite: **8 tests, 27 assertions** against `DB_DATABASE=testing`.
- Coverage includes additive schema, targeted publication, cross-school isolation, guardian authority, consent delegation, emergency contacts, capacity waitlisting, traceable changes, cancellation retention, attendance timing and permission-scoped workspaces.
- Current complete automated suite: **45 tests, 233 assertions** against `DB_DATABASE=testing`.

## Public content governance completed

- Added school-scoped, versioned content-review records with immutable decided history and retained submission snapshots.
- New and edited gallery items are drafts until submitted and approved by a different authorized user; pending items cannot be edited or archived.
- Cross-school decisions and self-approval are rejected. Rejection and change requests require a decision note.
- Existing active gallery rows remain approved during migration, preserving current public content.
- Public gallery queries now include only active, approved persisted items. Removed fabricated fallback school events and images so an empty gallery is honest.
- Added soft archival for gallery items so review history does not point at permanently deleted public content.

Focused content-governance verification:

- Content governance suite: **6 tests, 24 assertions** against `DB_DATABASE=testing`.
- Coverage includes migration compatibility, draft visibility, idempotent/versioned submission, independent approval, immutable decisions, tenant denial, required notes, edit-to-draft and pending-archive protection.
- Current complete automated suite: **51 tests, 257 assertions** against `DB_DATABASE=testing`.

## Multiple-guardian authority completed

- Expanded existing parent-child links rather than creating replacement accounts or a parallel relationship system.
- Added relationship type, one active primary contact, digest preference, academic/attendance/portfolio/growth permissions and active date boundaries.
- Existing links are retained; the migration deterministically marks the oldest link per student primary without deleting duplicates.
- New links are verified by the authorized manager and become primary only when no active primary exists.
- Hard unlinking was replaced with reversible deactivation. If the primary link is deactivated, the next active guardian is promoted; history remains intact.
- Assignments, student details, broadcasts, school calendar and event consent now exclude inactive links and respect the relevant authority boundary.
- Admission enrolment now creates a verified, explicitly scoped guardian link.

Focused guardian verification:

- Guardian relationship suite: **5 tests, 13 assertions** against `DB_DATABASE=testing`.
- Coverage includes additive schema, multiple guardians, explicit authority, atomic primary switching, reversible deactivation and academic-access revocation.
- Current complete automated suite: **56 tests, 270 assertions** against `DB_DATABASE=testing`.

## Remaining roadmap

| Phase | Scope | State |
|---|---|---|
| Foundation | Queue/jobs, health/readiness, security headers, no-cache controls | Code complete; migration/runtime deployment pending |
| Teaching | Assignments, structured questions, submissions, grading, reminders | Core complete; reminders/mail and deployment pending |
| Admissions | Documents, interviews, notes, offers, fee confirmation | Core complete; mail and deployment pending |
| Community | Staff, resources, calendar/events, content review | Queue-free core complete; reminder delivery and deployment pending |
| Family | Multi-guardian model, appointments, alerts, weekly digest | Feature integration complete; migrations and delivery acceptance pending |
| Finance | Approval, ledger, reconciliation, receipts, then disabled-by-default providers | Feature integration complete; migrations and provider acceptance pending |
| Student development | Recognition, birthdays, consent-driven memory books | Feature integration complete; migrations and privacy/delivery acceptance pending |
| Safety critical | Transport and authorized pickup | Feature integration complete; migrations and safety acceptance pending |
| Platform | Laravel 12/package/bootstrap upgrade | Blocked pending regression coverage and package upgrades |

## Deployment gates and current parity update

The broad feature-parity pass added routes, role permissions, dashboard navigation, public/webhook endpoints, and 36 additive migrations for school life, clubs, House Points/Dojo, timetable and CBT enhancements, fees/payments, appointments, transport, recognitions, birthdays, parent digests, memory books, operations/audit, library borrowing, and personalised learning.

- Focused parity suite: **4 tests, 39 assertions** passed against the isolated `testing` database. It covers the imported schemas, route registration, role permissions, public/authenticated route boundaries, safe AI-off behavior, and Elite's four-CA result contract.
- Complete regression suite: **58 tests, 328 assertions** passed against `DB_DATABASE=testing`.
- `php artisan view:cache` passed, then compiled views were cleared.
- `git diff --check` and PHP syntax checks passed for changed application files.
- Elite's public identity defaults use Elites International College and its Awka address. WaterSpring sample clubs/gallery assets and stale runtime labels were removed or made school-configurable; no WaterSpring records or credentials were copied.
- All 36 `2026_12_15_*.php` migrations have only been exercised in the isolated test database. None has been applied to the operational database.
- Full payment, mail, queue-worker, scheduler, and safety-critical transport acceptance remains deployment-specific. Provider integrations remain disabled until Elite credentials and webhook configuration are supplied.
- The new set builds on earlier phases in this document. Full regression passed after the final parity and branding changes.

The old roadmap's House Points exclusion is superseded by the user's explicit request for all features. House Points and Dojo are included in this branch.

- Payment providers remain disabled until Elite-owned credentials and webhook URLs are configured and verified.
- No production database migration will be run without a fresh backup and a reviewed migration set.
- The current delivery request authorizes committing and pushing this feature branch. Merge, deployment, migrations and provider calls remain separate operations.
- Empty curriculum/AI states remain honest; no WaterSpring school data or generated placeholders will be imported.
