<?php

namespace Tests\Unit;

use App\Models\StaffProfile;
use App\Models\User;
use App\Support\PublicSeo;
use Tests\TestCase;

class PublicSeoTest extends TestCase
{
    public function test_academic_page_metadata_uses_configured_school_location(): void
    {
        $meta = PublicSeo::pageMeta('academics', config('public-school'));

        $this->assertSame(route('academics'), $meta['canonical']);
        $this->assertStringContainsString('Awka, Anambra', $meta['description']);
        $this->assertStringNotContainsString('Akure', $meta['description']);
    }

    public function test_every_managed_public_page_has_unique_complete_metadata(): void
    {
        $pages = PublicSeo::pages(config('public-school'));

        $this->assertSame(array_keys(PublicSeo::MANAGED_PAGES), array_keys($pages));
        $this->assertCount(count($pages), array_unique(array_column($pages, 'title')));
        $this->assertCount(count($pages), array_unique(array_column($pages, 'canonical')));

        foreach ($pages as $page) {
            $this->assertNotSame('', $page['title']);
            $this->assertNotSame('', $page['description']);
            $this->assertLessThanOrEqual(80, mb_strlen($page['title']));
            $this->assertLessThanOrEqual(160, mb_strlen($page['description']));
            $this->assertTrue($page['indexable']);
        }
    }

    public function test_page_level_indexing_setting_is_respected(): void
    {
        $settings = config('public-school');
        data_set($settings, 'seo.gallery.indexable', false);

        $this->assertFalse(PublicSeo::pageMeta('gallery', $settings)['indexable']);
        $this->assertTrue(PublicSeo::pageMeta('contact', $settings)['indexable']);
    }

    public function test_evidence_sensitive_content_requires_explicit_verification(): void
    {
        $items = [
            ['label' => 'Unverified number', 'target' => 1200],
            ['label' => 'Explicitly rejected', 'target' => 85, 'verified' => false],
            ['label' => 'Approved number', 'target' => 30, 'verified' => true],
        ];

        $this->assertSame(
            [['label' => 'Approved number', 'target' => 30, 'verified' => true]],
            PublicSeo::verifiedPublicItems($items),
        );
        $this->assertSame([], PublicSeo::verifiedPublicItems('not-an-array'));
    }

    public function test_public_page_schema_is_valid_json_and_uses_stable_entity_ids(): void
    {
        $schema = PublicSeo::schema('contact', config('public-school'));
        $encoded = json_encode($schema, JSON_THROW_ON_ERROR);
        $decoded = json_decode($encoded, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('https://schema.org', $decoded['@context']);
        $this->assertSame(route('home').'#organization', $decoded['@graph'][0]['@id']);
        $this->assertSame(route('home').'#website', $decoded['@graph'][1]['@id']);
        $this->assertSame(route('contact').'#webpage', $decoded['@graph'][2]['@id']);
    }

    public function test_staff_profile_metadata_and_schema_use_the_name_based_canonical_url(): void
    {
        $user = new User;
        $user->name = 'Amina Nwosu';

        $profile = new StaffProfile;
        $profile->job_title = 'Mathematics Teacher';
        $profile->bio = 'Supports students in mathematics and problem solving.';
        $profile->setRelation('user', $user);

        $meta = PublicSeo::staffProfileMeta($profile, config('public-school'), 'amina-nwosu');
        $schema = PublicSeo::staffProfileSchema($profile, $meta);

        $this->assertSame(route('team.show', ['staffName' => 'amina-nwosu']), $meta['canonical']);
        $this->assertSame('Amina Nwosu | '.PublicSeo::siteName(config('public-school')), $meta['title']);
        $this->assertSame('ProfilePage', $meta['schemaType']);
        $this->assertSame($meta['canonical'], $schema['@graph'][1]['url']);
        $this->assertSame($meta['canonical'].'#person', $schema['@graph'][1]['about']['@id']);
    }

    public function test_duplicate_staff_names_receive_deterministic_unique_slugs(): void
    {
        $firstProfile = new StaffProfile;
        $firstProfile->id = 10;
        $firstProfile->setRelation('user', new User(['name' => 'Amina Nwosu']));

        $secondProfile = new StaffProfile;
        $secondProfile->id = 11;
        $secondProfile->setRelation('user', new User(['name' => 'Amina Nwosu']));

        $slugs = PublicSeo::staffSlugMap(collect([$firstProfile, $secondProfile]));

        $this->assertSame('amina-nwosu', $slugs->get(10));
        $this->assertSame('amina-nwosu-2', $slugs->get(11));
    }
}
