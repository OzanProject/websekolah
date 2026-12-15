<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\News;
use App\Models\SchoolProfile;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsBestPracticeTest extends TestCase
{
    use RefreshDatabase;

    private function seedProfile(): SchoolProfile
    {
        return SchoolProfile::create([
            'school_name' => 'SMPN 4 Kadupandak',
            'school_tagline' => 'Berkarakter & Berprestasi',
            'stat_student' => 487,
            'stat_teacher' => 38,
            'stat_class' => 18,
            'stat_achievement' => 52,
        ]);
    }

    public function test_news_detail_renders_seo_jsonld_lcp_image_paragraphs_and_responsive_share_buttons(): void
    {
        $this->seedProfile();

        $author = User::factory()->create(['name' => 'Admin Humas', 'role' => 'admin', 'is_approved' => true]);
        $category = Category::create(['name' => 'Pengumuman', 'slug' => 'pengumuman']);

        $news = News::create([
            'title' => ['id' => 'Sosialisasi PPDB Tahun Ajaran 2026/2027 Resmi Dibuka'],
            'slug' => 'sosialisasi-ppdb-2026-2027',
            'content' => ['id' => "Paragraf pertama tentang sosialisasi PPDB.\n\nParagraf kedua tentang jalur pendaftaran."],
            'image' => 'https://images.pexels.com/photos/8617715/pexels-photo-8617715.jpeg',
            'date' => '2026-01-15',
            'category_id' => $category->id,
            'author_id' => $author->id,
        ]);

        $response = $this->get(route('news.show', $news->slug));

        $response->assertOk();

        // SEO meta tags & JSON-LD
        $response->assertSee('<meta property="og:type" content="article">', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
        $response->assertSee('property="article:published_time"', false);
        $response->assertSee('"@type":"NewsArticle"', false);
        $response->assertSee('"@type":"BreadcrumbList"', false);
        $response->assertSee('aria-label="Breadcrumb"', false);

        // LCP hero image should load eagerly with high priority, not lazy
        $response->assertSee('loading="eager"', false);
        $response->assertSee('fetchpriority="high"', false);

        // Plain-text double newline converted to distinct <p> paragraphs
        $response->assertSee('<p>Paragraf pertama tentang sosialisasi PPDB.</p>', false);
        $response->assertSee('<p>Paragraf kedua tentang jalur pendaftaran.</p>', false);

        // Share buttons must be visible on responsive/mobile (no hidden md:flex on WA/FB/X/Copy)
        $response->assertSee('aria-label="Bagikan ke WhatsApp"', false);
        $response->assertSee('aria-label="Bagikan ke Facebook"', false);
        $response->assertSee('aria-label="Bagikan ke X"', false);
        $response->assertSee('id="copyLinkBtn"', false);
        $response->assertDontSee('hidden md:flex', false);
    }

    public function test_html_sanitizer_strips_xss_and_preserves_safe_formatting(): void
    {
        $dirty = '<p>Halo <strong>Dunia</strong></p>'
            . '<script>alert("xss")</script>'
            . '<img src="https://example.com/a.jpg" onerror="alert(1)" alt="Foto">'
            . '<a href="javascript:alert(2)">Bad Link</a>'
            . '<a href="https://example.com" target="_blank">Good Link</a>'
            . '<iframe src="https://evil.example.com/phish"></iframe>'
            . '<iframe src="https://www.youtube.com/embed/LXb3EKWsInQ"></iframe>';

        $clean = HtmlSanitizer::clean($dirty);

        $this->assertStringContainsString('<p>Halo <strong>Dunia</strong></p>', $clean);
        $this->assertStringNotContainsString('<script>', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('evil.example.com', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertStringContainsString('https://www.youtube.com/embed/LXb3EKWsInQ', $clean);
    }

    public function test_reading_time_handles_arabic_unicode_and_related_news_prioritizes_same_category(): void
    {
        $this->seedProfile();

        $author = User::factory()->create(['role' => 'admin', 'is_approved' => true]);
        $catA = Category::create(['name' => 'Prestasi', 'slug' => 'prestasi']);
        $catB = Category::create(['name' => 'Kegiatan', 'slug' => 'kegiatan']);

        $arabicWords = implode(' ', array_fill(0, 250, 'مدرسة'));

        $current = News::create([
            'title' => ['id' => 'Berita Utama'],
            'slug' => 'berita-utama',
            'content' => ['id' => "<p>{$arabicWords}</p>"],
            'date' => '2026-01-10',
            'category_id' => $catA->id,
            'author_id' => $author->id,
        ]);

        // Older article in SAME category should appear BEFORE newer articles in other category
        $sameCat = News::create([
            'title' => ['id' => 'Prestasi Lama Sama Kategori'],
            'slug' => 'prestasi-lama',
            'content' => ['id' => '<p>Isi</p>'],
            'date' => '2025-01-01',
            'category_id' => $catA->id,
            'author_id' => $author->id,
        ]);

        foreach (range(1, 3) as $i) {
            News::create([
                'title' => ['id' => "Kegiatan Baru {$i}"],
                'slug' => "kegiatan-baru-{$i}",
                'content' => ['id' => '<p>Isi</p>'],
                'date' => "2026-02-0{$i}",
                'category_id' => $catB->id,
                'author_id' => $author->id,
            ]);
        }

        // 250 Arabic words -> ceil(250 / 200) = 2 minutes
        $this->assertSame(2, $current->reading_time);

        $response = $this->get(route('news.show', $current->slug));
        $response->assertOk();
        $response->assertSee($sameCat->title);
    }
}
