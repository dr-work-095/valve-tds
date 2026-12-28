<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Models\Admin;
use App\Models\SeoPage;
use App\Support\SeoManager;
use Database\Seeders\SeoPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSeoPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_manage_seo_pages_and_guest_pages_render_meta(): void
    {
        $this->seed(SeoPageSeeder::class);

        $superAdmin = Admin::create([
            'name' => 'Super Admin',
            'email' => 'seo-super@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Admin,
            'is_active' => true,
        ]);

        $salesAdmin = Admin::create([
            'name' => 'Sales Admin',
            'email' => 'seo-sales@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Sales,
            'is_active' => true,
        ]);

        // Sales admin is forbidden
        $this->actingAs($salesAdmin, 'admin')
            ->get(route('admin.seo-pages.index'))
            ->assertForbidden();

        // Super admin sees seeded pages
        $this->actingAs($superAdmin, 'admin')
            ->get(route('admin.seo-pages.index'))
            ->assertOk()
            ->assertSee('Landing Page')
            ->assertSee('Sales Orders Feature');

        $homeSeo = SeoPage::where('page_key', 'home')->firstOrFail();

        // Super admin updates SEO metadata
        $this->actingAs($superAdmin, 'admin')
            ->put(route('admin.seo-pages.update', $homeSeo), [
                'meta_title' => 'Custom ValveDesk Title',
                'meta_description' => 'Custom description for ValveDesk home page.',
                'meta_keywords' => 'valves, datasheets',
                'robots' => 'index,follow',
                'og_title' => 'ValveDesk OG Title',
                'og_description' => 'ValveDesk OG Description',
                'schema_json' => '{"@context":"https://schema.org","@type":"WebSite","name":"ValveDesk"}',
            ])
            ->assertRedirect(route('admin.seo-pages.edit', $homeSeo));

        SeoManager::forgetCache();
        auth('admin')->logout();

        // Guest landing page renders updated tags
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<title>Custom ValveDesk Title</title>', false)
            ->assertSee('content="Custom description for ValveDesk home page."', false)
            ->assertSee('property="og:title" content="ValveDesk OG Title"', false)
            ->assertSee('application/ld+json', false);

        // Sitemap & robots.txt work
        $this->get(route('seo.sitemap'))
            ->assertOk()
            ->assertHeader('content-type', 'application/xml; charset=UTF-8')
            ->assertSee('/features/sales-orders', false);

        $this->get(route('seo.robots'))
            ->assertOk()
            ->assertHeader('content-type', 'text/plain; charset=UTF-8')
            ->assertSee('Sitemap:', false);
    }

    public function test_noindex_page_is_excluded_from_sitemap(): void
    {
        $this->seed(SeoPageSeeder::class);

        $superAdmin = Admin::create([
            'name' => 'Super Admin',
            'email' => 'seo-noindex@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Admin,
            'is_active' => true,
        ]);

        $page = SeoPage::where('page_key', 'features.datasheets')->firstOrFail();

        $this->actingAs($superAdmin, 'admin')
            ->put(route('admin.seo-pages.update', $page), [
                'meta_title' => 'Hidden Datasheets',
                'robots' => 'noindex,nofollow',
            ])
            ->assertRedirect(route('admin.seo-pages.edit', $page));

        $this->get(route('seo.sitemap'))
            ->assertOk()
            ->assertDontSee('/features/datasheets', false);
    }
}
