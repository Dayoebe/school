# Elite Deployment Checklist

This checklist describes release gates. Completing local code work does not prove deployment or production readiness.

## Before release

- [ ] Confirm the intended branch/commit and review the complete diff.
- [ ] Confirm WaterSpring has no modifications from this project.
- [ ] Preserve the existing staged `.codex` item unless its owner explicitly removes it.
- [ ] Run Composer install from the lock file with the deployment PHP version.
- [ ] Run npm install/build from the lock file and verify the Vite manifest.
- [ ] Confirm Elite branding, URLs, contact details, mail identity and assets.
- [ ] Confirm no WaterSpring credentials, records, copy or identifiers entered the build.
- [ ] Create and checksum a fresh Elite database backup.
- [ ] Run all migrations/tests against an isolated test database first.
- [ ] Review every migration for CA1-CA4 preservation and existing-row safety.

## Runtime configuration

- [ ] Use a supported PHP runtime with DOM/XML; the verified local CLI is `/usr/bin/php8.4`.
- [ ] Set production environment/debug values appropriately.
- [ ] Confirm trusted proxies, HTTPS redirects and security headers behind the real proxy.
- [ ] Confirm database, session, cache and queue drivers.
- [ ] When queue features land, provision a supervised worker and failed-job monitoring before enabling reminders.
- [ ] Provision the scheduler and verify its heartbeat/overlap locks.
- [ ] Apply the reviewed queue migration after a fresh backup; then set `QUEUE_CONNECTION=database` only when a supervised worker is running.
- [ ] Apply the reviewed assignments migration after the same verified backup and run the permission-matrix sync before granting access.
- [ ] Review and apply the admissions pipeline migration; confirm the legacy admission/document reference remains readable before accepting new applications.
- [ ] Review and apply the staff, resources and school-events migrations; sync permissions before granting access.
- [ ] Review every guardian event-consent delegate before publishing an event that requires consent.
- [ ] Review and apply the content-governance migration; verify existing gallery rows and assign independent submitter/reviewer duties.
- [ ] Review and apply the guardian-authority migration; verify every child with multiple guardians, primary contact and delegated permissions.
- [ ] Configure monitoring to use `/health` for liveness and `/health/ready` for dependency alerts.
- [ ] Expect readiness to return HTTP 503 until the scheduler heartbeat is current and queue storage is healthy.
- [ ] Run `php artisan ops:health`, `php artisan schedule:list`, and `php artisan queue:failed` during release verification.
- [ ] Keep ClassPilot disabled until Elite-owned provider configuration is present.
- [ ] Keep Paystack/Flutterwave disabled until Elite-owned keys, webhook secrets and callback URLs are configured.
- [ ] Never expose secrets in health endpoints, logs, UI or diagnostics.

## Release verification

- [ ] Home, login, password reset, dashboard and logout work over the production URL.
- [ ] Existing administrator, teacher, parent and student accounts retain intended access.
- [ ] Existing student/parent/teacher records and historical results are readable.
- [ ] CA1, CA2, CA3 and CA4 each enforce 0-10; exam enforces 0-60; total is correct.
- [ ] Individual/bulk entry, imports/exports, analytics, history, publication and print/PDF retain four CAs.
- [ ] Admissions, academic setup, teacher assignment, promotion and parent-child scoping pass representative flows.
- [ ] Admissions review, interview, offer acceptance, fee confirmation and one-time credential handoff pass with test applicants before public use.
- [ ] Invalid/expired offer tokens reveal no applicant information; private admission documents reject users from other schools.
- [ ] New module permissions deny unauthorized roles and constrain records to the correct school.
- [ ] Teacher assignment publishing is limited to assigned classes/subjects; student submissions, grading and parent linked-child visibility pass representative flows.
- [ ] Assignment and submission attachments remain private and downloads reject unrelated users.
- [ ] Event publication targets only intended active classes; unrelated guardians cannot see or answer responses.
- [ ] Consent-required events reject guardians without explicit per-child authority; deadlines, capacity, cancellation and post-start attendance pass representative flows.
- [ ] New or edited gallery items remain private until independently approved; self-review and cross-school decisions fail.
- [ ] Inactive guardian links lose family access, one active primary contact remains, and reactivation does not erase relationship history.
- [ ] Private media/documents cannot be fetched by guessed IDs or stale URLs.
- [ ] PWA/service worker does not cache authenticated/private HTML.
- [ ] Mail/notifications use test recipients before real delivery is enabled.
- [ ] Payment webhook signatures, replay/idempotency, receipts, reconciliation and reversals pass sandbox acceptance before live mode.
- [ ] Health/readiness endpoints report only safe status and fail correctly when dependencies are unavailable.
- [ ] Responsive/browser acceptance covers key transitions at 390, 768, 1024 and 1440 px.

## Rollback readiness

- [ ] Record the previous application commit/artifact and deployment commands.
- [ ] Keep the fresh pre-release database backup and checksum available.
- [ ] Document whether each migration rollback is data-preserving.
- [ ] Prefer rolling back application code while retaining additive tables over deleting newly collected data.
- [ ] If data restoration is unavoidable, stop writes and obtain explicit approval before restoring.

## Current release status

The parity branch is not deployed, merged, pushed or production-certified. The queue, assignments, admissions, staff, resources, events, content-governance and guardian-authority migrations are unapplied. Admissions/assignment/event mail, payment providers, real AI-provider acceptance, queue workers, remote CI and full browser/accessibility acceptance remain unverified.
