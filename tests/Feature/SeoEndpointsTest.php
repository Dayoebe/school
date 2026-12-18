<?php

namespace Tests\Feature;

use App\Support\PublicSeo;
use DOMDocument;
use DOMXPath;
use Tests\TestCase;

class SeoEndpointsTest extends TestCase
{
    public function test_every_public_page_renders_complete_indexable_metadata_and_one_h1(): void
    {
        config()->set('public-school.default_school_id', 0);
        $titles = [];

        foreach (array_keys(PublicSeo::MANAGED_PAGES) as $routeName) {
            $response = $this->get(route($routeName));
            $this->assertSame(200, $response->getStatusCode(), $routeName.' should render successfully.');

            $dom = new DOMDocument;
            libxml_use_internal_errors(true);
            $dom->loadHTML($response->getContent());
            libxml_clear_errors();
            $xpath = new DOMXPath($dom);

            $this->assertSame(1, $xpath->query('//h1')->length, $routeName.' should render exactly one H1.');
            $this->assertSame(1, $xpath->query('//link[@rel="canonical"]')->length, $routeName.' should render one canonical.');
            $this->assertSame(route($routeName), $xpath->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href'));
            $this->assertStringStartsWith('index, follow', $xpath->query('//meta[@name="robots"]')->item(0)?->getAttribute('content') ?? '');
            $this->assertNotSame('', $xpath->query('//meta[@name="description"]')->item(0)?->getAttribute('content') ?? '');
            $this->assertNotSame('', $xpath->query('//meta[@property="og:image"]')->item(0)?->getAttribute('content') ?? '');
            $this->assertNotSame('', $xpath->query('//meta[@name="twitter:image"]')->item(0)?->getAttribute('content') ?? '');

            $title = trim($xpath->query('//title')->item(0)?->textContent ?? '');
            $this->assertNotSame('', $title);
            $titles[] = $title;

            foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
                $this->assertIsArray(json_decode($script->textContent, true, 512, JSON_THROW_ON_ERROR));
            }
        }

        $this->assertCount(count($titles), array_unique($titles), 'Public page titles must be unique.');
    }

    public function test_robots_txt_advertises_the_sitemap_and_blocks_private_areas(): void
    {
        $this->get(route('seo.robots'))
            ->assertOk()
            ->assertSee('Disallow: /dashboard', false)
            ->assertSee('Sitemap: '.route('seo.sitemap'), false);
    }

    public function test_sitemaps_are_valid_xml_and_exclude_private_routes(): void
    {
        foreach (['seo.sitemap', 'seo.sitemap.pages', 'seo.sitemap.images'] as $routeName) {
            $response = $this->get(route($routeName));
            $response->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

            $xml = simplexml_load_string($response->getContent());
            $this->assertNotFalse($xml, $routeName.' must return valid XML.');
        }

        $pageSitemap = $this->get(route('seo.sitemap.pages'))->getContent();
        foreach (['/login', '/dashboard', '/students', '/results', '/admission/offer/'] as $privatePath) {
            $this->assertStringNotContainsString($privatePath, $pageSitemap);
        }

        foreach (array_keys(PublicSeo::MANAGED_PAGES) as $routeName) {
            $this->assertStringContainsString(route($routeName), $pageSitemap);
        }
    }

    public function test_ai_discovery_files_are_plain_text_and_reference_canonical_discovery_urls(): void
    {
        foreach (['seo.llms', 'seo.llms-full', 'seo.ai'] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        }

        $this->get(route('seo.llms-full'))
            ->assertSee(route('home'), false)
            ->assertSee(route('seo.sitemap'), false)
            ->assertSee('private and should not be indexed', false);
    }

    public function test_authentication_page_is_noindex_and_not_structured_as_a_public_page(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('name="robots" content="noindex, nofollow"', false)
            ->assertDontSee('application/ld+json', false);
    }

    public function test_static_public_pages_do_not_load_the_livewire_runtime(): void
    {
        config()->set('public-school.default_school_id', 0);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('/livewire/livewire.js', false)
            ->assertSee('public-', false);

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('/livewire/livewire.js', false);
    }
}
