<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationAdminTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_approved' => true,
        ]);
    }

    public function test_navigation_edit_renders_tabs_quick_links_and_custom_pages_without_external_alpine_cdn(): void
    {
        $admin = $this->createAdmin();

        Page::create([
            'title' => 'Sejarah Sekolah',
            'slug' => 'sejarah-sekolah',
            'content' => '<p>Sejarah</p>',
            'is_active' => true,
        ]);

        Page::create([
            'title' => 'Halaman Nonaktif',
            'slug' => 'nonaktif',
            'content' => '<p>Draft</p>',
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.navigations.edit'));

        $response->assertOk();
        $response->assertSee('id="navTabs"', false);
        $response->assertSee('/halaman/sejarah-sekolah', false);
        $response->assertDontSee('/halaman/nonaktif', false);
        $response->assertDontSee('cdn.jsdelivr.net/npm/alpinejs', false);
        $response->assertDontSee('*dropdown*', false);
    }

    public function test_navigation_update_sanitizes_empty_items_and_saves_clean_structure(): void
    {
        $admin = $this->createAdmin();

        $payload = [
            ['title' => 'Beranda', 'url' => '/', 'is_dropdown' => false, 'children' => []],
            ['title' => '  ', 'url' => '/kosong', 'is_dropdown' => false, 'children' => []],
            [
                'title' => 'Profil',
                'url' => '',
                'is_dropdown' => true,
                'children' => [
                    ['title' => 'Visi Misi', 'url' => '/profil'],
                    ['title' => '', 'url' => '/invalid-empty'],
                    ['title' => 'Fasilitas', 'url' => '/fasilitas'],
                ],
            ],
            [
                'title' => 'Dropdown Kosong',
                'url' => '',
                'is_dropdown' => true,
                'children' => [],
            ],
        ];

        $response = $this->actingAs($admin)->put(route('admin.navigations.update'), [
            'header_navigations_json' => json_encode($payload),
            'nav_title' => ['Beranda', '  ', 'Kontak'],
            'nav_url' => ['/#home', '/skip', '/kontak'],
            'link_title' => ['Kemdikbud', ''],
            'link_url' => ['https://www.kemdikbud.go.id', 'https://ignored.example.com'],
        ]);

        $response->assertRedirect(route('admin.navigations.edit'));
        $response->assertSessionHas('success');

        $profile = SchoolProfile::firstOrFail();

        $this->assertCount(2, $profile->header_navigations);
        $this->assertSame('Beranda', $profile->header_navigations[0]['title']);
        $this->assertSame('Profil', $profile->header_navigations[1]['title']);
        $this->assertCount(2, $profile->header_navigations[1]['children']);
        $this->assertCount(2, $profile->footer_navigations);
        $this->assertCount(1, $profile->footer_related_links);
    }

    public function test_navigation_update_rejects_unsafe_javascript_urls_in_header_and_footer(): void
    {
        $admin = $this->createAdmin();

        $badHeader = $this->actingAs($admin)->put(route('admin.navigations.update'), [
            'header_navigations_json' => json_encode([
                ['title' => 'XSS', 'url' => 'javascript:alert(1)', 'is_dropdown' => false, 'children' => []],
            ]),
        ]);
        $badHeader->assertSessionHasErrors('header_navigations_json');

        $badChild = $this->actingAs($admin)->put(route('admin.navigations.update'), [
            'header_navigations_json' => json_encode([
                [
                    'title' => 'Menu',
                    'url' => '',
                    'is_dropdown' => true,
                    'children' => [
                        ['title' => 'Sub XSS', 'url' => 'javascript:alert(2)'],
                    ],
                ],
            ]),
        ]);
        $badChild->assertSessionHasErrors('header_navigations_json');

        $badFooter = $this->actingAs($admin)->put(route('admin.navigations.update'), [
            'nav_title' => ['Bad'],
            'nav_url' => ['javascript:alert(3)'],
        ]);
        $badFooter->assertSessionHasErrors('nav_url.0');
    }
}
