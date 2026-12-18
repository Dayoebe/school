# SEO Post-Deployment Checklist

Record the deploy date, commit, operator, hosting target, backup location, and rollback decision before starting. A local green test run does not prove the live release.

## 1. Approval and recovery gate

- [ ] Confirm the intended commit and review the implementation report/diff.
- [ ] Obtain school approval for identity, contact details, copy, public staff profiles, social links, images, and crawler policy.
- [ ] Review prospectus claims, facilities, transport, timetable, examination references, uniforms, clubs, programme stages, and admissions details against current records.
- [ ] Leave About statistics, events, calendar items, and testimonials unchecked unless evidence/consent is recorded; unchecked records remain stored but hidden.
- [ ] Take independent application-file and database backups; record how each backup was verified.
- [ ] Confirm the previous release can be restored without overwriting new enquiries or registrations.

## 2. Shared-hosting release

- [ ] Confirm the hosting PHP CLI and web runtime satisfy `composer.json`; use that verified binary for Artisan and Composer.
- [ ] Keep the production `.env`, keys, uploads, and storage data in place—never upload the local `.env`.
- [ ] Set and verify `APP_ENV=production`, `APP_DEBUG=false`, the HTTPS apex `APP_URL`, database settings, mail settings, and `PUBLIC_SCHOOL_ID`.
- [ ] Confirm the configured public-school record exists and is the intended institution.
- [ ] Install locked production dependencies with the host's normal non-interactive Composer command.
- [ ] Build Vite assets in the approved build environment with `npm ci` and `npm run build`, or upload the exact reviewed build artifacts according to the existing release process.
- [ ] Run migrations only after reviewing pending migrations and taking the database backup; this SEO release does not itself prove migration safety.
- [ ] Link storage if required, preserve writable permissions for `storage` and `bootstrap/cache`, then rebuild Laravel caches.
- [ ] Verify the document root points to Laravel's `public/` directory and that Apache rewrite/override support is enabled.
- [ ] If a proxy/CDN terminates TLS, verify trusted-proxy and HTTPS redirect behavior before enabling cache rules.

Suggested commands must use the host's verified PHP/Composer paths:

```bash
php artisan about
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
php artisan migrate:status
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Do not run `migrate --force` merely because it appears here; run it only if reviewed pending migrations belong to the approved release.

## 3. Host, TLS, and redirects

- [ ] `https://elitesinternationalcollege.com/` returns 200 with the expected release.
- [ ] HTTP apex redirects once to HTTPS apex.
- [ ] HTTP and HTTPS `www` redirect once to HTTPS apex.
- [ ] Redirects preserve path and query string and do not loop behind the proxy/CDN.
- [ ] Certificate chain, expiry, hostname coverage, HSTS policy, and mixed-content behavior are acceptable.
- [ ] A random nonexistent URL returns the branded 404 with a 404 status, not 200.

## 4. Public route smoke test

- [ ] `/`, `/about`, `/team`, `/academics`, `/open-learning`, `/face-of-the-week`, `/why-elites`, `/admission`, `/prospectus`, `/gallery`, and `/contact` return the intended status.
- [ ] An approved name-based staff profile loads; a legacy numeric profile URL redirects correctly; an unknown/private profile does not expose data.
- [ ] Admission and contact forms load, validate, submit safely, and deliver/store data through the existing workflow.
- [ ] Navigation, mobile menu, accordions, gallery filtering/modal, programme tabs, and important calls to action work with browser JavaScript enabled.
- [ ] Pages remain understandable in rendered HTML and do not show raw Alpine expressions or large layout shifts.
- [ ] No severe browser console errors, failed same-origin assets, insecure requests, or unexpected 500s occur.

## 5. Page-level SEO acceptance

For every indexable public page:

- [ ] Exactly one useful H1 is present.
- [ ] Title and description are unique, accurate, and within the CMS guidance.
- [ ] Canonical is the clean HTTPS apex URL without `school_id` or tracking parameters.
- [ ] Robots is `index,follow`; pages disabled in Website Settings are `noindex` and absent from the page sitemap.
- [ ] Open Graph and Twitter tags use an accessible, approved image with a stable absolute URL.
- [ ] Internal links resolve without redirect chains or broken targets.
- [ ] Informative images have useful alt text and declared dimensions; decorative images use empty alt text.
- [ ] Visible school name/address/phone/email agree across Home, Contact, footer, and structured data.

Verify login and authenticated portal pages emit `noindex,nofollow` and are excluded from sitemaps.

## 6. Structured data and crawl endpoints

- [ ] Decode each JSON-LD block and test representative final URLs with Schema.org Validator and Google's supported rich-result tooling.
- [ ] Confirm organization/school, website, webpage, breadcrumb, contact, admission, programme, FAQ, and profile entities match visible approved content.
- [ ] Remove any property that is unsupported, hidden, stale, or not evidenced; validation success alone does not make a claim true.
- [ ] `/robots.txt`, `/sitemap.xml`, `/sitemap-pages.xml`, and `/sitemap-images.xml` return valid content and the correct MIME type.
- [ ] Sitemap locations use canonical HTTPS apex URLs and include only public/indexable records.
- [ ] `/llms.txt` and `/llms-full.txt` contain current public facts and no private routes or invented claims.
- [ ] Fetch a sample with Googlebot/Bingbot user agents and confirm the same public content is served.

## 7. Google Search Console

- [ ] Use an organization-controlled Google account and verify a Domain property by DNS where possible; retain a second owner.
- [ ] Confirm both `www` and non-`www` variants resolve to the canonical host.
- [ ] Submit `https://elitesinternationalcollege.com/sitemap.xml` and record the submitted/discovered counts.
- [ ] Inspect Home, Admission, Academics, Contact, one staff profile, and one lower-priority page with URL Inspection.
- [ ] Request indexing only for priority URLs after the final content is verified.
- [ ] Monitor Page Indexing, Crawl Stats, HTTPS, Manual Actions, Security Issues, structured-data reports, Core Web Vitals, queries, pages, countries, and devices.
- [ ] Recheck after several days and after 28 days; submission is a discovery hint, not an indexing guarantee.

## 8. Bing Webmaster Tools and optional IndexNow

- [ ] Verify the site directly or import the verified Search Console property into an organization-controlled Bing account.
- [ ] Submit the canonical sitemap and inspect representative URLs.
- [ ] Review crawl/indexing issues and search-performance reports.
- [ ] If IndexNow is adopted, store its key safely, submit only changed canonical public URLs, and log failures/retries. IndexNow does not guarantee indexing.

## 9. Local presence

- [ ] Claim or update the official Google Business Profile and Bing Places listing under school control.
- [ ] Use the same approved school name, complete address, phone, canonical website, category, hours, and map pin everywhere.
- [ ] Merge/close duplicates through provider processes rather than creating additional listings.
- [ ] Upload only approved, representative photos and keep student privacy/consent records.
- [ ] Correct reputable education/local directory records that show old names, addresses, domains, or telephone numbers.
- [ ] Ask for genuine feedback through the normal school process; never buy, gate, or incentivise positive reviews.

## 10. Performance, accessibility, and privacy

- [ ] Run PageSpeed Insights on Home and at least one image-heavy/interactive page on mobile and desktop after caches/CDN settle.
- [ ] Record field Core Web Vitals when available; treat local Lighthouse as diagnostic lab evidence only.
- [ ] Confirm compression, immutable hashed-asset caching, image caching, and sensible HTML cache policy.
- [ ] Check keyboard navigation, focus, labels, contrast, reduced motion, zoom, and screen-reader landmarks.
- [ ] Configure GA4 or another analytics tool only after ownership, retention, consent/cookie requirements, IP/data handling, and a measurement plan are approved.
- [ ] Do not expose student, parent, applicant, or staff personal data in analytics URLs/events.

## 11. Monitoring cadence

### First hour

- [ ] Check deployment logs, 404/500s, form delivery, queues, mail, assets, redirects, and representative pages.

### First 72 hours

- [ ] Recheck sitemap processing, URL inspection, crawl errors, security warnings, uptime, and server response time.

### Monthly and each term

- [ ] Review query/page performance without promising rankings or a timetable.
- [ ] Review admissions dates, contact data, staff publication permissions, statistics, testimonials/consent, events, programmes, and prospectus claims.
- [ ] Check broken links, redirects, sitemap drift, Core Web Vitals, local listings, expiring certificates, and stale content.

## 12. Rollback triggers

Rollback or disable the affected feature if the release causes persistent 5xx errors, broken admissions/contact submissions, authentication/authorization regression, private-data exposure, redirect loops, missing assets, or broad accidental `noindex`/robots blocking.

After rollback, preserve logs and new user submissions, clear/rebuild caches for the restored release, repeat the critical smoke tests, and document the cause and next safe attempt.
