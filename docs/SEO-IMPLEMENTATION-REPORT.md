# Elites International College SEO Implementation Report

## Executive summary

This report records the repository audit, live-site baseline, implementation, and verification completed on 17–18 December 2026. The application now has a centralized SEO layer, page-specific metadata, canonical URLs, a sitemap index with page and image sitemaps, crawl policy files, connected JSON-LD entities, server-rendered public gallery content, page-level CMS indexing controls, and a lighter JavaScript path for static public pages.

No Git push, production deployment command, webmaster-account change, analytics-account change, or database migration was performed. The live host was audited separately; local success must not be treated as proof that every working-tree change is deployed.

No ranking position, traffic increase, rich result, indexing outcome, or Core Web Vitals pass is guaranteed.

## Verified school identity

The Akure/Ondo references were not used for public SEO. The current source of truth is:

| Field | Verified value | Evidence used |
| --- | --- | --- |
| Public name | Elites International College Awka / Elites International School branding | School record ID 1 and published public pages |
| City/state | Awka, Anambra State, Nigeria | School record, published About page, public settings |
| Address | 13 Chief Mbanefo E. Uduezue Street, Umubele, Awka, Anambra State, Nigeria | Published About/header/contact content and public settings |
| Primary phone | +234 806 602 5508 | Published public pages and public settings |
| Public email | info@elitesinternationalcollege.com | Published public pages, school record, and public settings |
| Canonical domain | https://elitesinternationalcollege.com | Live host and application configuration target |
| Primary public school record | `PUBLIC_SCHOOL_ID=1` | Local school records and the new explicit public-school setting |

The database also contains a separate “Elites International Basic School” record. Public metadata and sitemaps are restricted to the configured primary public school to prevent cross-school metadata or profile leakage.

Legacy Akure text found in private dashboard/result/email templates was replaced with `config('app.name')`. Academic calculations and business logic were not changed.

## Repository and architecture audit

| Area | Finding |
| --- | --- |
| Framework | Laravel 10.50.2; Composer requirement PHP `^8.1` |
| Verified local runtime | PHP 8.4.28 |
| Interactive UI | Livewire 3 with Alpine; static public pages now use a separate Alpine bundle |
| Frontend build | Vite 6, Tailwind CSS, Font Awesome |
| Public controller | `PageController` supplies public pages and school-scoped records |
| SEO controller | `SeoController` supplies robots, sitemaps, `llms.txt`, `llms-full.txt`, and `ai.txt` |
| Shared metadata | `PublicSeo` plus the public branch of `layouts/app.blade.php` |
| Settings source | `SiteSettings`, `SiteSetting`, and the authorized Website Settings Livewire component |
| Public content sources | Site settings, schools, public staff profiles, active gallery categories/items, clubs, recognitions, events, and Open Learning |
| Media | Local assets plus Cloudinary-backed staff/gallery media; the media library is reused by settings |
| Hosting | Apache/shared-hosting-compatible Laravel deployment; HTTPS/apex rules are in `public/.htaccess` |
| Private surfaces | Authentication, dashboards, students, parents, results, CBT, fees, and administrative routes are not included in public sitemaps and render noindex metadata |

The existing architecture was extended. No parallel CMS, SEO package, blog platform, queue requirement, or external infrastructure dependency was introduced.

## Live website audit baseline

Checked on 18 December 2026:

| URL | Result |
| --- | --- |
| `/` | 200 |
| `/about` | 200 |
| `/academics` | 200 |
| `/admission` | 200 |
| `/why-elites` | 200 |
| `/prospectus` | 200 |
| `/gallery` | 200 |
| `/contact` | 200 |
| `/team` | 200 |
| `/robots.txt` | 200, `text/plain` |
| `/sitemap.xml` | 200, XML |

All three tested alternate hosts now redirect permanently to the HTTPS apex host:

- `http://elitesinternationalcollege.com/` → `https://elitesinternationalcollege.com/`
- `https://www.elitesinternationalcollege.com/` → `https://elitesinternationalcollege.com/`
- `http://www.elitesinternationalcollege.com/` → `https://elitesinternationalcollege.com/`

Earlier production spot checks returned transient 500/503 responses for public pages. The final paced audit returned 200 for every listed public URL. Continue monitoring server logs and uptime; one successful crawl does not establish production reliability.

## Problems identified and resolution

| Priority | Problem | Resolution/status |
| --- | --- | --- |
| Critical | Public pages previously returned 500 for missing partial/data/schema assumptions | Existing fixes were verified; public-route tests and local HTTP checks now pass |
| High | Public school context could drift between school records | Added `PUBLIC_SCHOOL_ID`, default-school resolution, and indexing restriction |
| High | CMS exposed SEO fields for only 5 of 11 public page families | Extended the existing Website Settings workflow to every managed public page |
| High | No page-level CMS indexing control | Added an “Allow indexing” control; noindex pages are automatically omitted from page sitemaps and JSON-LD |
| High | Gallery titles, captions, and images depended on Alpine templates | Server-rendered gallery categories/cards while preserving search, filters, and modal behavior |
| High | Static pages loaded the full Livewire runtime | Added a 19.79 KB gzip Alpine bundle for static public pages; Livewire remains on pages that use components |
| High | Homepage Alpine insertion caused large layout shift | Server-rendered statistics and programme panels; local CLS improved from 0.836 to 0 |
| High | Private CBT layout contained a hard-coded Google Ads tag | Removed third-party tracking from the authenticated exam layout |
| Medium | Staff images lacked explicit intrinsic dimensions | Added width/height, decoding, lazy/eager loading, and fetch priority as appropriate |
| Medium | Missing-role configuration could crash the homepage statistics query | Public statistics now degrade safely for database-query or missing-role errors |
| Medium | Old Akure text remained in private metadata/email templates | Replaced with the configured application identity |
| Medium | Long metadata could be cut in the middle of a word | Added word-aware truncation with a bounded ellipsis |
| Outstanding | Shared CSS bundle is about 288 KB uncompressed | Build succeeds; a public/dashboard CSS split is a later performance project |
| Outstanding | Production field Core Web Vitals are unknown | Requires post-deployment Search Console/CrUX evidence |

## Metadata and canonical implementation

Every managed public route receives:

- unique title and description fallbacks;
- CMS overrides with 80/160-character validation;
- canonical URL without tracking or school-selection parameters;
- index/follow or noindex/nofollow directives;
- Open Graph title, description, image, URL, type, site name, and locale;
- Twitter card title, description, and image;
- language and hreflang declarations;
- a validated absolute social image fallback.

Current local school-scoped metadata is summarized below. The final production host is the HTTPS apex domain; local tests intentionally use the configured local `APP_URL`.

| Page | Current title | Primary intent |
| --- | --- | --- |
| Home | Elites International College Awka plus approved motto | Institutional/local discovery |
| About | About Elites International College Awka \| Mission, Values and Student Success | Identity, mission, values |
| Team | Our Team \| Elites International College Awka | Leadership and public staff profiles |
| Academics | Academics and Curriculum in Awka, Anambra | Academic pathways and support |
| Open Learning | Open Learning \| Free AI-Guided Lessons at Elites | Public learning resource |
| Face of the Week | Face of the Week \| Elites International College Awka | Published recognition archive |
| Why Elites | Choosing a School in Awka, Anambra | Family consideration and differentiators |
| Admission | Student Admission Registration | Application intent and process |
| Prospectus | School Prospectus | Detailed school information |
| Gallery | School Gallery | School life and approved media |
| Contact | Contact Elites International College Awka | Calls, email, visit, and enquiry |

Staff profiles use deterministic name slugs, unique canonicals, `ProfilePage` metadata, and `Person` structured data. Duplicate names receive stable numeric suffixes.

## Structured data implementation

The JSON-LD graph uses stable IDs rooted at the canonical homepage:

- `EducationalOrganization` + `School` at `#organization`;
- `WebSite` at `#website`;
- page-specific `WebPage`, `AboutPage`, `ContactPage`, `CollectionPage`, or `LearningResource` at `#webpage`;
- `BreadcrumbList` for non-home pages;
- `ProfilePage` and `Person` for approved staff profiles;
- `ImageObject` for primary images;
- `ItemList` for visible academic programme sections;
- `Service` for the visible admissions service;
- `FAQPage` only where matching visible FAQ content exists.

Name, address, phone, email, logo, social links, and page descriptions come from published site settings or school records. No ratings, review totals, awards, accreditations, or success statistics were created.

Evidence-sensitive About-page collections now fail closed: statistics, dated updates, calendar entries, and testimonials remain stored but are not rendered unless an authorized editor explicitly marks each item verified for publication. The current unverified fixed figures, past 2026 entries, and named testimonials are therefore absent from rendered HTML. The editor records verification as a boolean alongside the item; approval must be based on a current record and, for testimonials, documented consent.

Automated tests decode every rendered public JSON-LD block with `JSON_THROW_ON_ERROR`. External Rich Results and Schema.org validation remain post-deployment owner checks because they must inspect the final public URL.

## Sitemap, robots, and AI discovery

| Endpoint | Purpose | Verification |
| --- | --- | --- |
| `/sitemap.xml` | Sitemap index | Valid XML; references page and image sitemaps |
| `/sitemap-pages.xml` | Indexable canonical pages and public staff profiles | Valid XML; private paths excluded |
| `/sitemap-images.xml` | Logo, public staff, and active gallery images | Valid XML with captions/titles |
| `/robots.txt` | Public crawl access and private-path crawl reduction | Returns plain text and advertises `/sitemap.xml` |
| `/llms.txt` | Concise institutional discovery map | Returns canonical public links |
| `/llms-full.txt` | Expanded public digest and contact/entity facts | Explicitly separates private portal functionality |
| `/ai.txt` | Retrieval/citation guidance | References canonical public information |

Search/retrieval crawlers such as OAI-SearchBot, ChatGPT-User, and PerplexityBot are allowed public-page access. Training-focused crawlers (GPTBot, Google-Extended, and CCBot) are disallowed by default as an owner policy choice. Robots rules are not used as authentication; private records remain protected by application authorization.

Sitemap `lastmod` values derive from relevant source-file or database update timestamps. They are not replaced with the request time.

## On-page, internal linking, and media

- All 11 managed public pages render exactly one H1 in the automated suite.
- A local crawl checked 20 unique internal page/asset targets and found no 4xx/5xx targets.
- Home, Academics, Admission, Prospectus, Why Elites, Gallery, and Contact are naturally interlinked.
- Gallery cards are now present in initial HTML, with title, caption, category, date, school, image URL, alt text, width, height, lazy loading, and responsive Cloudinary transformations.
- Staff list images are lazy loaded; the main staff profile portrait is eager with high fetch priority.
- The homepage statistics use live records instead of unsupported fixed numbers.
- Existing school-provided prospectus content was preserved. The owner must review time-sensitive timetables, transport details, facilities, examination references, clubs, and uniform information before deployment.
- Identifiable student/staff media must remain subject to publication consent and the existing public/active flags.

## Performance verification

Lighthouse was run against the local PHP server in headless Chrome with simulated mobile throttling. These are lab results, not production field data.

| Metric/category | Initial local run | Final local run |
| --- | ---: | ---: |
| Performance | 38 | 77 |
| Accessibility | 100 | 100 |
| Best Practices | 100 | 100 |
| SEO | 100 | 100 |
| FCP | 3.3 s | 3.8 s |
| LCP | 6.6 s | 4.2 s |
| CLS | 0 | 0 |
| TBT | 3,400 ms | 0 ms |

An intermediate runtime-only run exposed CLS 0.836; server-rendering homepage dynamic sections returned CLS to 0. The final LCP is still above the 2.5-second target. Lighthouse identifies unused shared CSS and missing development-server text compression as the main remaining opportunities. Production gzip/Brotli, cache headers, real hosting response time, and a future public/dashboard CSS split require separate verification.

INP cannot be established from a one-user lab run. Use the Search Console Core Web Vitals report or CrUX after sufficient production traffic.

## Automated and local verification

Completed successfully:

- PHP syntax checks for edited PHP classes and tests;
- focused PHPUnit suite: **13 tests, 260 assertions**;
- metadata/canonical/robots/Open Graph/Twitter checks across all managed public routes;
- unique title and canonical assertions;
- one-H1-per-page assertions;
- JSON-LD decoding;
- sitemap XML parsing and private-route exclusion;
- robots and AI-discovery content types;
- authentication-page noindex behavior;
- static-page Livewire exclusion and interactive-page Livewire inclusion;
- Blade clear/cache compilation;
- Vite production build;
- `git diff --check`;
- local HTTP 200 checks for public/discovery endpoints;
- local internal-link and image-target crawl;
- headless Chrome desktop/mobile gallery render with 8 cards and no severe JavaScript errors.

Admission submission, authenticated student/parent/admin workflows, and production account integrations were not mutated during this SEO task. Existing authentication and authorization code was preserved. A full production smoke test still belongs in the deployment window.

## CMS SEO management

Authorized Website Settings users can now manage every public page’s:

- SEO title;
- meta description;
- absolute social image URL;
- index/noindex state.

The existing draft, approval, and publish workflow is retained. A page switched off for indexing emits noindex, is removed from the page sitemap, and does not emit public JSON-LD. Access remains governed by the existing `manage school settings` and approval permissions.

About-page statistics, updates, calendar items, and testimonials also expose an explicit publication-approval checkbox. Existing unchecked entries are preserved in settings but hidden from the public page.

## Analytics and conversion measurement

No public GA4 property or consent configuration was available, so no placeholder or fabricated ID was added. The private CBT Google Ads tag was removed to avoid sending authenticated exam-page activity to a third party.

If the owner approves analytics, configure one public GA4 property and a privacy/consent policy, then measure only:

- admission enquiry submission;
- admission application start and successful submission;
- contact-form submission;
- phone, email, and WhatsApp clicks;
- prospectus download.

Never send names, admission reference numbers, student IDs, examination content/results, parent information, or form-field values to analytics.

## Content authority assessment

The repository has public gallery, recognition, event, Open Learning, and settings workflows, but no general-purpose public editorial/article publishing system with author/category/date/SEO fields. A new blog was not introduced because that would be a separate content-governance feature. The initial 20-article plan is in `docs/SEO-KEYWORD-STRATEGY.md`; publish only reviewed, first-hand school content.

## Files changed in this working tree

### Application and configuration

- `app/Http/Controllers/PageController.php`
- `app/Http/Controllers/SeoController.php`
- `app/Livewire/Schools/ManageSiteSettings.php`
- `app/Support/PublicSeo.php`
- `app/Support/SiteSettings.php`
- `config/livewire.php`
- `config/public-school.php`
- `vite.config.mjs`

### Views and frontend

- `resources/css/app.css`
- `resources/js/public.js` (new)
- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/dashboard.blade.php`
- `resources/views/layouts/result.blade.php`
- `resources/views/layouts/exam.blade.php`
- `resources/views/livewire/result/pages/print.blade.php`
- `resources/views/livewire/result/pages/print-class.blade.php`
- `resources/views/livewire/schools/manage-site-settings.blade.php`
- `resources/views/livewire/site/gallery.blade.php`
- `resources/views/livewire/site/home.blade.php`
- `resources/views/livewire/site/staff-profile.blade.php`
- `resources/views/livewire/site/team.blade.php`
- `resources/views/emails/attendance/parent-alert.blade.php`

### Tests and documentation

- `tests/TestCase.php` (new test bootstrap in this working tree)
- `tests/Unit/PublicSeoTest.php` (new)
- `tests/Feature/SeoEndpointsTest.php` (new)
- `docs/SEO-IMPLEMENTATION-REPORT.md` (new)
- `docs/SEO-KEYWORD-STRATEGY.md` (new)
- `docs/SEO-POST-DEPLOYMENT-CHECKLIST.md` (new)

Generated Vite assets are produced by `npm run build` and remain governed by the repository’s existing ignore/deployment policy.

## Outstanding owner/deployment actions

1. Review and approve all public copy, staff profiles, qualifications, gallery media, programme claims, facilities, transport, examination references, fees, dates, and contact details.
2. Confirm `APP_URL=https://elitesinternationalcollege.com` and `PUBLIC_SCHOOL_ID=1` in production.
3. Deploy through the existing shared-hosting procedure; do not upload the local `.env`.
4. Rebuild assets and Laravel caches in the deployed release.
5. Run the post-deployment checklist in this repository.
6. Verify Google Search Console and Bing Webmaster Tools with owner-controlled accounts, then submit `/sitemap.xml`.
7. Run Google Rich Results Test and Schema Markup Validator against deployed URLs.
8. Obtain production PageSpeed/CrUX data and prioritize LCP/CSS work based on field evidence.
9. Confirm crawler policy, especially the deliberate training-crawler blocks.
10. Decide whether to implement consent-aware GA4 and IndexNow; neither is required for indexing and neither guarantees it.

## Authoritative implementation references

- Google Search sitemap guidance: https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap
- Google Search robots meta guidance: https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag
- Google structured-data guidelines: https://developers.google.com/search/docs/appearance/structured-data/sd-policies
- Google organization structured data: https://developers.google.com/search/docs/appearance/structured-data/organization
- Google Search Console setup: https://developers.google.com/search/docs/monitor-debug/search-console-start
- Bing sitemap guidance: https://www.bing.com/webmasters/help/Sitemaps-3b5cf6ed
- Bing IndexNow guidance: https://www.bing.com/indexnow/getstarted
