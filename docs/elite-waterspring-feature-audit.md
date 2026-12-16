# Elite / WaterSpring Feature Audit

Audit date: 2026-12-03  
Target: `/opt/lampp/htdocs/elites`  
Read-only reference: `/opt/lampp/htdocs/WaterSpring`

## Executive summary

Both local repositories exist and boot under `/usr/bin/php8.4`. Elite is Laravel 10.50.2 / Livewire 3.8.2; WaterSpring is Laravel 12.71.0 / Livewire 3.8.11. Elite is not an empty predecessor: it already has mature academic, result, CBT, attendance, admissions, fee-invoice, PWA, curriculum, ClassPilot, Open Learning, behaviour, intervention, support, growth-timeline, and portfolio features. The safest route to parity is incremental Laravel-10-compatible ports, followed by a separately tested framework upgrade. Replacing Elite's dependency manifests or migration history with WaterSpring's is unsafe.

Elite's operational database is connected and all 20 repository migrations are applied. It contains 365 users, 230 student records, 4,407 results, 186 term reports, 22 parent records, 3 fee invoices, and one admission registration. These records must not be reset, reseeded, or converted to WaterSpring data.

The critical assessment boundary is confirmed in Elite's schema and implementation: `ca1_score`, `ca2_score`, `ca3_score`, and `ca4_score` are each 0-10, examination is 0-60, and the total is 0-100. WaterSpring's `2026_11_05_000000_change_result_assessment_structure` migration must never be applied or adapted to remove Elite's CA3/CA4 fields.

### Current feature-parity implementation update

The original audit below describes the pre-port baseline. The current branch now wires the remaining requested school-life, family, finance, recognition, transport, operations, Dojo/House, and personalised-learning modules through routes, permissions, navigation, and 36 additive migrations. The focused feature suite passes (4 tests, 39 assertions), and the complete suite passes (58 tests, 328 assertions), including isolated migration coverage. This is code-level integration, not production deployment or end-to-end acceptance: the new migrations have not been applied to the operational database, and queue/mail/payment configuration still requires deployment-specific setup and acceptance.

Elite's public identity defaults use Elites International College and the Awka address. WaterSpring-specific gallery and club examples are not used as Elite content. Do not copy reference-school records, photos, credentials, or operational data.

## Repository and runtime comparison

| Area | Elite | WaterSpring | Decision |
|---|---|---|---|
| Git | `feature/waterspring-feature-parity`, based on `e1173f2`; staged `.codex` preserved | `main`, clean during audit | Never modify WaterSpring; do not remove `.codex` |
| Laravel | 10.50.2 | 12.71.0 | Port features compatibly before framework upgrade |
| PHP requirement | `^8.1` | `^8.2`, locked platform 8.2.12 | Use `/usr/bin/php8.4` for Elite tooling |
| Livewire | 3.8.2 installed | 3.8.11 installed | Same major; verify component behavior after each port |
| Permissions | spatie/permission 5.11.1 | 6.25.0 | Adapt APIs and permission data; do not copy tables |
| Auth/API | Sanctum 3.3.3 | Sanctum 4.3.3 | Preserve Elite middleware behavior |
| PDF | dompdf 2.2.0 | 3.1.2 | Upgrade separately before Laravel 12 |
| Frontend | Vite 6, Tailwind 3.2 | Vite 8, Tailwind 3.4 | No blind asset-manifest replacement |
| Queue | `sync` | `database` | Queue-dependent ports require a jobs migration and worker deployment |
| Session | database | database | Preserve Elite sessions and CSRF behavior |
| Routes | 187 | 218 | Missing routes map to the modules below |
| Automated tests | 3 files; focused feature coverage | no repository test files found | New ports require Elite-side tests |

Laravel 12 is currently blocked by the locked/direct versions of dompdf, IDE Helper, Query Detector, Larastan, Prompts, Sanctum, Collision, and spatie/permission, plus the Laravel 10 application constraint and Symfony/Carbon dependency generation. A controlled upgrade is feasible only after upgrading/replacing these packages and testing middleware/bootstrap differences. It is not safe as an incidental part of a feature copy.

## Feature comparison

Status definitions: **Present** means an Elite route/component/model was found; **Partial** means the core exists but WaterSpring has material workflow additions; **Missing** means WaterSpring implementation exists but Elite has no corresponding module; **Excluded** means it conflicts with an explicit Elite decision.

| Domain | Elite status | WaterSpring additions or difference | Recommended treatment |
|---|---|---|---|
| Academic years / terms | Present | term themes and consolidated academic-period middleware | Adapt theme fields and middleware only after schema review |
| Classes / groups / sections / subjects | Present | family subject/teacher views and broader curriculum visibility | Port read-only family views with school/child scoping |
| Teacher assignment | Present | responsibility/dashboard refinements | Compare behavior, not filenames, and retain Elite role rules |
| Timetables | Present / Partial | structured time-slot fields, seeded weekdays, family visibility, dashboard widget | Add nullable columns incrementally; never overwrite existing timetables |
| Syllabi / schemes | Present | already adapted from WaterSpring | Retain Elite implementation and test school scope |
| Curriculum / Open Learning | Present | already adapted | Populate only from Elite-published curriculum |
| Admissions | Present / deployment pending | private document entities, interviews, append-only notes, hashed offer acceptance, fee confirmation and guarded student/parent enrolment are adapted | Apply the additive migration after backup; deliver offer links manually until queue/mail acceptance |
| Student profiles / progression / promotion / graduation | Present | credential-readiness workflow and username support | Port readiness as additive fields and checks |
| Activity timeline / portfolio | Present | already adapted; WaterSpring also connects recognitions, events, clubs, house points, memory book | Keep privacy gates; extend only as source modules land |
| Recognition / Face of the Week | Implemented in current branch | governed recognition records, public cards and semester scope | Review privacy/publication configuration; migration and acceptance pending |
| Birthdays | Implemented in current branch | privacy settings, directory, greetings and delivery tracking | Verify consent and configure queue/mail before enabling delivery |
| Assignments | Partial | school-scoped publishing, structured questions, private submissions, auto/manual grading and family visibility are now adapted; reminders/mail remain disabled | Deploy the additive schema and permission sync first; enable outbound delivery only after worker/mail acceptance |
| ClassPilot | Present / Partial | core already adapted | Preserve disabled-by-default provider behavior; correct all four-CA context |
| CBT | Present / Partial | import service and attempt-integrity hardening | Port integrity changes first; adapt importer to Elite assessment rules |
| Clubs / extracurricular | Implemented in current branch | club activities, plans, weekly agendas | Migration pending; create only Elite-approved club data |
| Behaviour / intervention / student support | Present | core already adapted; WaterSpring schedules support reminders | Add reminder command only with safe delivery and queue setup |
| House points | Implemented in current branch | houses, rules, awards, challenges and Dojo integration | Restored under the user's explicit "all features" request; migration pending |
| Memory books | Implemented in current branch | consent, editions, entries, export and immutable activity integration | Configure guardian authority and private defaults before use |
| Results CA1-CA4 | Present / Critical | WaterSpring uses CA1/CA2 20 each; Elite uses four CAs 10 each | Never copy WaterSpring result migration/calculation; audit every integration |
| Result entry / bulk upload | Present | WaterSpring no longer uses legacy exam records and has CBT import | Retain Elite's four score fields and 10/10/10/10/60 validation |
| Result views / history / publication / analytics / printing | Present | annual export formatter and newer UX refinements | Adapt presentation/calculation selectively; add golden-result tests first |
| Grade systems | Present | no structural reason to replace | Preserve Elite configuration and records |
| Parent accounts / linked children | Authority core present / deployment pending | multiple active guardians, one primary contact, scoped permissions, verification and reversible deactivation | Apply after backup; use the authority fields in each later family workflow |
| Parent appointments | Implemented in current branch | availability, appointments, notes, reminders and deliveries | Migration pending; configure queue/mail before delivery |
| Weekly parent digest | Implemented in current branch | consent/settings, builder, delivery history and family/admin UI | Keep opt-in and evidence-based; configure queue/mail before delivery |
| Attendance notifications | Partial | attendance exists; parent alert mail service missing | Add opt-in notification tracking and retry-safe mail |
| Fee catalogue / invoices | Implemented in current branch | class scope, approval workflow, pricing defaults, payment ledger and balances | Migration pending; preserve existing invoice data |
| Payment recording / reconciliation / reversal / receipts | Implemented in current branch | ledger, attempts, transactions, reconciliation and receipt controller | Verify idempotency/audit paths before operational use |
| Paystack / Flutterwave | Implemented in current branch | clients, signatures, callbacks, webhooks and status commands | Keep disabled until Elite credentials are configured and payment acceptance is complete |
| Staff directory | Present / deployment pending | departments, existing-account profiles, private-by-default team pages | Apply the additive migration after backup; review and publish profiles explicitly |
| Resources / library / assets | Present / deployment pending | school-scoped stock, atomic loans/returns and recoverable archival are adapted | Apply the additive migration after backup; create only verified inventory records |
| Calendar / events / RSVP | Core present / deployment pending | school-scoped event lifecycle, class targeting, explicit guardian consent, RSVP history and attendance are adapted | Apply the additive migration after backup; reminders remain disabled pending worker/mail acceptance |
| Notices / broadcasts | Present | WaterSpring uses queued broadcast delivery and richer event reminders | Preserve current notices; add retry/idempotency around new deliveries |
| Gallery / media library | Governed core present / deployment pending | public gallery now requires independent review and exposes persisted approved items only | Extend the generic workflow to later public modules as they are adapted |
| Content review / approval | Core present / deployment pending | immutable versioned reviews, tenant scope, independent decisions and required rejection notes | Reuse for recognition and memory books when those modules land |
| Audit history | Implemented in current branch | queryable `audit_events` UI and immutable records | Migration pending; retain sensitive-metadata redaction |
| Transport / pickup | Implemented in current branch | routes, stops, assignments, events, notifications and authorized pickup guardians | Treat as safety-critical; complete authorization acceptance before use |
| Operations health | Implemented in current branch | dashboard/actions extend the earlier liveness/readiness foundation | Migration pending; verify queue/scheduler deployment gates |
| Backups | Partial | Elite controller exists; WaterSpring has encrypted backup/create/verify commands and pruning | Add encrypted service without replacing existing recovery artifacts |
| Account security | Partial | WaterSpring adds pending-account control, no-cache and security-header middleware | Port in isolation and verify login, reset, sessions and proxy HTTPS |
| Queue / scheduled tasks | Partial | WaterSpring database queue and reminders/backups/pruning schedule | Add infrastructure before enabling mail-heavy features |
| PWA / offline | Present | compare service-worker caching behavior during browser acceptance | Preserve Elite URLs/branding and prevent private-page caching |
| Public site | Present / Partial | WaterSpring has team, prospectus, recognition and richer branded pages | Reuse structure only; retain all Elite identity/copy/assets |

## Missing implementation inventory

The initial audit found 24 WaterSpring Livewire components absent from Elite, including assignments, appointments, birthdays, calendar/events, clubs, payments, memory books, operations health, recognition, resources, staff and transport. Assignments, staff, resources and the queue-free event core have since been adapted in controlled slices; the remaining items are dependency graphs, not copy lists. For example, appointments require availability and delivery tables; payments require provider-neutral ledger records, signature verification, callback/webhook routes and reconciliation; memory books require consent and media access.

WaterSpring also contains 13 additional console commands, four jobs, 14 mail classes, five security/account middleware classes, and three feature configuration files. Enabling their schedules before queue, mail, provider configuration, and idempotency are ready would be unsafe.

## Assessment audit and non-negotiable rules

Elite's `results` table currently contains all four CA fields. `ScoreValidator` enforces 0-10 for each CA, 0-60 for exams and 0-100 total. Individual and bulk upload components reference all four CAs. Result calculation, display, exports, PDFs, publication, analytics, history, imports and AI/context consumers must follow the same invariant.

The audit found one concrete violation in `ClassPilot/Workspace`: a parent-facing published-result context included only CA1 and CA2. That defect is the first implementation fix on this branch. Regression tests must assert the exact ordered score vector `[ca1, ca2, ca3, ca4]`, including valid zero values.

Do not port WaterSpring's result-assessment migration, two-CA validation, result templates, import headings, or calculations without rewriting them for Elite. Do not drop `exam_records` merely because WaterSpring did: Elite still has routes/controllers around that legacy feature, even though its current table has zero records.

## Architectural risks

1. **Operational data:** any migration must be additive, nullable/default-safe, school-scoped and reversible where practical. A fresh backup is required immediately before applying new migrations.
2. **School scope:** copied queries must constrain `school_id` directly or through authorized relationships; super-admin behavior must remain explicit.
3. **Authorization:** permission names and role grants differ. Registering routes without permission-matrix and policy work creates either 403 regressions or data exposure.
4. **Queue semantics:** Elite's synchronous queue cannot safely absorb WaterSpring's reminder/digest/payment mail volume. Queue migration, worker ownership and failed-job handling are prerequisites.
5. **Framework drift:** Laravel 12 middleware/bootstrap assumptions cannot be copied into Laravel 10's Kernel registration unchanged.
6. **Identity/privacy:** public pages, email text, defaults and assets must use Elite settings and persisted data, never WaterSpring copy or records.
7. **Payments:** provider callbacks require idempotency, signature verification, exact money handling and reconciliation. UI alone is not a payment implementation.
8. **Test deficit:** WaterSpring currently supplies no repository test suite. Elite must build its own coverage around each adapted feature.

## Recommended implementation order

The sequence below was written before the current parity integration. Use the update above for current implementation status; deployment and acceptance gates remain in force.

1. Four-CA regression lock and correction of cross-feature consumers.
2. Queue/jobs foundation, security middleware and secret-safe health/readiness endpoints.
3. Assignments and structured questions with notifications disabled until mail/worker acceptance.
4. Admissions pipeline and document access.
5. Staff directory, resources and calendar/events (adapted), then content governance.
6. Multi-guardian expansion, appointments, attendance alerts and weekly digest.
7. Provider-neutral fee ledger, approval, receipts and reconciliation; payment providers last and disabled by default.
8. Recognition/birthdays, then consent-driven memory books.
9. Transport and authorized pickup as a separately reviewed safety-critical release.
10. Laravel 12 dependency/bootstrap upgrade on its own branch after feature regression coverage is materially stronger.

## Evidence and limits

This audit used local filesystem inventories, Git state, Composer locks, Artisan versions/routes/migration status, permission/scheduler/route comparisons, and read-only live-schema/count queries. It did not change WaterSpring or apply database migrations. It is a code-and-schema audit, not production certification, provider acceptance, browser accessibility proof, or deployment verification.
