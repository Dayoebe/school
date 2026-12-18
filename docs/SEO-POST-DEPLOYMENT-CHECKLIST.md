# SEO Post-Deployment Checklist

## Before deployment

- [ ] Review the implementation report and confirm the page copy, public staff profiles, images, and crawler policy are approved.
- [ ] Back up the production application and database using the school's normal deployment process.
- [ ] Deploy the code and required asset build using the shared-hosting procedure; do not copy local `.env` or credentials.
- [ ] Confirm production `APP_URL`, school settings, database connection, and HTTPS certificate are correct.
- [ ] Set `PUBLIC_SCHOOL_ID` to the intended primary public school (currently 1 in the supplied environment) and verify that record exists.
- [ ] Confirm Apache `mod_rewrite` and `.htaccess` overrides are enabled. If a CDN or proxy terminates TLS, verify the HTTPS redirect behavior there to avoid redirect loops.
- [ ] Clear/rebuild Laravel configuration, route, and view caches using the deployment procedure.

## Host and route checks

- [ ] `https://elitesinternationalcollege.com/` returns 200.
- [ ] `http://elitesinternationalcollege.com/` redirects to the HTTPS apex URL.
- [ ] Both HTTP and HTTPS `www` URLs redirect to the HTTPS apex URL while preserving the requested path and query string.
- [ ] `/prospectus`, `/gallery`, `/team`, `/about`, `/academics`, `/admission`, `/why-elites`, and `/contact` return the expected 200 responses.
- [ ] An existing legacy numeric team URL redirects to the matching name-based profile URL; an unknown profile returns 404.
- [ ] Public staff profiles have a unique name-based canonical URL, index/follow directives, the right title/description, and valid profile structured data.
- [ ] Non-public staff profiles and authenticated portal pages are not exposed as public indexed content.

## Metadata, structured data, and crawl files

- [ ] Inspect each public page's rendered title, meta description, canonical, Open Graph tags, and social preview image.
- [ ] Verify tracking parameters and `school_id` do not appear in canonical URLs.
- [ ] Validate JSON-LD with a structured-data validator; ensure school name, address, and contact details match the approved source of truth.
- [ ] Check `https://elitesinternationalcollege.com/robots.txt` and confirm disallowed paths do not include assets required to render public pages.
- [ ] Check `/sitemap.xml`, `/sitemap-pages.xml`, and `/sitemap-images.xml` return 200 and valid XML.
- [ ] Confirm sitemap URLs use HTTPS, the apex host, canonical paths, and only public pages/images. Submit `/sitemap.xml` (not `/sitemap_index.xml`) to webmaster tools.
- [ ] Confirm AI-readable text endpoints reflect current approved facts and public URLs.
- [ ] Validate redirects, canonicals, robots directives, and structured data after any CMS content or domain changes.

## Search visibility and local presence

- [ ] Verify the HTTPS site property in Google Search Console and Bing Webmaster Tools.
- [ ] Submit the sitemap and monitor indexing, crawl, and enhancement reports; request indexing for priority pages where appropriate.
- [ ] Configure analytics only after the school selects an account, consent requirements, and measurement plan. No GA4 tag is added by this implementation.
- [ ] Claim/update the official business profile(s) with consistent name, address, phone, website, hours, and school category. Do not create duplicate listings.
- [ ] Review reputable local directories and education listings for consistent school identity; correct outdated addresses rather than repeating them.
- [ ] Encourage genuine parent/community feedback through the school's normal process; do not buy reviews or offer incentives for positive ratings.
- [ ] Re-run a mobile performance/accessibility check (for example PageSpeed Insights) and fix material Core Web Vitals issues; no score has been measured as part of this code change.

## Ongoing checks

- [ ] Re-test the formerly failing `/prospectus`, `/gallery`, and `/team` production pages immediately after release.
- [ ] Check 404/500 logs and crawl reports after deployment; resolve broken internal links and accidental noindex/robots blocks.
- [ ] Review admissions dates, contact details, school location, statistics, events, and staff permissions at least once per term.
- [ ] Re-test redirects after hosting, CDN, DNS, or certificate changes.
- [ ] Keep a record of changes and monitor Search Console impressions/clicks over time; do not promise a specific ranking or timeline.
