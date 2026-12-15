<?php

namespace Tests\Feature;

use App\Imports\NewsImport;
use App\Models\Category;
use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewsAdminTest extends TestCase
{
    use RefreshDatabase;

    private function createPenulis(): User
    {
        return User::factory()->create([
            'name' => 'Penulis Humas',
            'role' => 'penulis',
            'is_approved' => true,
        ]);
    }

    public function test_news_index_ajax_and_show_render_external_images_category_and_sanitized_content(): void
    {
        $user = $this->createPenulis();
        $cat = Category::create(['name' => 'Prestasi', 'slug' => 'prestasi']);

        $news = News::create([
            'title' => ['id' => 'Juara 1 Sains'],
            'slug' => 'juara-1-sains',
            'content' => ['id' => '<p>Selamat kepada siswa!</p><script>alert(1)</script>'],
            'image' => 'https://images.pexels.com/photos/32279016/pexels-photo-32279016.jpeg',
            'date' => '2026-01-10',
            'category_id' => $cat->id,
            'author_id' => $user->id,
        ]);

        // Index page has no duplicate SweetAlert2 CDN
        $pageRes = $this->actingAs($user)->get(route('admin.news.index'));
        $pageRes->assertOk();
        $this->assertSame(1, substr_count($pageRes->getContent(), 'cdn.jsdelivr.net/npm/sweetalert2@11'));

        // Yajra AJAX JSON response
        $ajaxRes = $this->actingAs($user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('admin.news.index'));

        $ajaxRes->assertOk();
        $ajaxRes->assertJsonPath('recordsTotal', 1);
        $this->assertStringContainsString('https://images.pexels.com/photos/32279016/pexels-photo-32279016.jpeg', (string) $ajaxRes->json('data.0.thumbnail'));
        $this->assertStringNotContainsString('/storage/https://', (string) $ajaxRes->json('data.0.thumbnail'));
        $this->assertStringContainsString('Prestasi', (string) $ajaxRes->json('data.0.title'));

        // Admin show page renders external image, category, sanitized HTML, and no broken "Dilihat"
        $showRes = $this->actingAs($user)->get(route('admin.news.show', $news));
        $showRes->assertOk()
            ->assertSee('https://images.pexels.com/photos/32279016/pexels-photo-32279016.jpeg', false)
            ->assertDontSee('/storage/https://', false)
            ->assertSee('Prestasi')
            ->assertSee('Menit Baca')
            ->assertDontSee('Dilihat')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_news_store_accepts_large_image_sets_category_clean_slug_and_update_preserves_en(): void
    {
        Storage::fake('public');
        $user = $this->createPenulis();
        $cat = Category::create(['name' => 'Pengumuman', 'slug' => 'pengumuman']);

        $largeThumb = UploadedFile::fake()->image('thumb.jpg', 1200, 800)->size(4096);

        $this->actingAs($user)->post(route('admin.news.store'), [
            'title' => ['id' => 'Sosialisasi PPDB 2026'],
            'content' => ['id' => '<p>Isi berita</p><script>alert(9)</script>'],
            'date' => '2026-01-15',
            'category_id' => $cat->id,
            'image' => $largeThumb,
        ])->assertRedirect(route('admin.news.index'));

        $news = News::firstOrFail();
        $this->assertSame('sosialisasi-ppdb-2026', $news->slug);
        $this->assertSame($cat->id, $news->category_id);
        $this->assertSame($user->id, $news->author_id);
        $this->assertStringNotContainsString('<script>', $news->getTranslation('content', 'id'));
        Storage::disk('public')->assertExists($news->image);

        // Add EN translation then update ID only -> EN must be preserved
        $news->setTranslation('title', 'en', 'PPDB Socialization 2026');
        $news->setTranslation('content', 'en', '<p>English content</p>');
        $news->save();

        $this->actingAs($user)->put(route('admin.news.update', $news), [
            'title' => ['id' => 'Sosialisasi PPDB 2026'],
            'content' => ['id' => '<p>Isi diperbarui</p>'],
            'date' => '2026-01-16',
            'category_id' => $cat->id,
        ])->assertRedirect(route('admin.news.index'));

        $news->refresh();
        $this->assertSame('sosialisasi-ppdb-2026', $news->slug);
        $this->assertSame('PPDB Socialization 2026', $news->getTranslation('title', 'en'));
        $this->assertSame('<p>English content</p>', $news->getTranslation('content', 'en'));
    }

    public function test_news_import_supports_indonesian_headers_and_auto_links_category(): void
    {
        $user = $this->createPenulis();
        $this->actingAs($user);

        $importer = new NewsImport();

        $news = $importer->model([
            'judul' => 'Upacara Hari Pendidikan',
            'konten' => '<p>Berjalan khidmat.</p><script>bad()</script>',
            'tanggal' => '2026-05-02',
            'kategori' => 'Kegiatan',
        ]);

        $this->assertInstanceOf(News::class, $news);
        $this->assertSame('Upacara Hari Pendidikan', $news->getTranslation('title', 'id'));
        $this->assertSame('upacara-hari-pendidikan', $news->slug);
        $this->assertStringNotContainsString('<script>', $news->getTranslation('content', 'id'));
        $this->assertNotNull($news->category_id);
        $this->assertDatabaseHas('categories', ['slug' => 'kegiatan', 'name' => 'Kegiatan']);

        $this->assertNull($importer->model(['judul' => '   ']));
    }
}
