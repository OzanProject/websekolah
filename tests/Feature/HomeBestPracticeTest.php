<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\Category;
use App\Models\Extracurricular;
use App\Models\Facility;
use App\Models\Gallery;
use App\Models\News;
use App\Models\Program;
use App\Models\SchoolProfile;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\Video;
use App\Support\IconHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeBestPracticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_seo_ssr_h1_safe_sambutan_dynamic_school_name_and_fixed_media(): void
    {
        SchoolProfile::create([
            'school_name' => 'SMPN 1 Nusantara',
            'school_tagline' => 'Unggul & Berkarakter',
            'school_description' => 'Sekolah unggulan di Nusantara.',
            'visi' => ['id' => 'Menjadi sekolah terdepan'],
            'misi' => ['id' => ['Misi satu', 'Misi dua']],
            'stat_student' => 512,
            'stat_teacher' => 42,
            'stat_class' => 16,
            'stat_achievement' => 75,
            'kepsek_name' => 'Drs. Ahmad',
            'sambutan_content' => ['id' => '<p>Selamat datang.</p><script>alert("xss")</script>'],
            'ppdb_active' => true,
            'ppdb_slug' => 'pendaftaran',
            'hero_slides' => [
                [
                    'image' => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?w=1600&q=80',
                    'tag' => 'Resmi',
                    'title' => 'Selamat Datang di SMPN 1 Nusantara',
                    'desc' => 'Deskripsi slide pertama.',
                ],
            ],
        ]);

        $author = User::factory()->create(['role' => 'admin', 'is_approved' => true]);
        $cat = Category::create(['name' => 'Prestasi', 'slug' => 'prestasi']);

        News::create([
            'title' => ['id' => 'Berita Eksternal'],
            'slug' => 'berita-eksternal',
            'content' => ['id' => '<p>Konten berita</p>'],
            'image' => 'https://images.pexels.com/photos/8617715/pexels-photo-8617715.jpeg',
            'date' => '2026-01-15',
            'category_id' => $cat->id,
            'author_id' => $author->id,
        ]);

        Program::create([
            'title' => ['id' => 'Program FA'],
            'description' => ['id' => 'Deskripsi'],
            'icon' => 'fa-star',
        ]);

        Facility::create([
            'title' => ['id' => 'Lab Komputer'],
            'description' => ['id' => '40 PC modern'],
            'image_path' => 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158',
            'icon' => 'fa-laptop',
        ]);

        Extracurricular::create([
            'name' => ['id' => 'Pramuka'],
            'description' => ['id' => 'Kegiatan kepanduan'],
            'icon' => 'fa-trophy',
        ]);

        Agenda::create([
            'title' => 'Upacara Bendera',
            'date' => now()->addDays(3)->format('Y-m-d'),
            'time' => '07:00',
            'location' => 'Lapangan',
        ]);

        Gallery::create([
            'title' => ['id' => "Jum'at Bersih"],
            'image_path' => 'https://images.unsplash.com/photo-1561489422-45de3d015e3e',
        ]);

        Testimonial::create([
            'name' => 'Siti',
            'role' => 'Orang Tua',
            'quote' => ['id' => 'Sekolah "terbaik" untuk anak kami!'],
        ]);

        Video::create([
            'title' => ['id' => 'Video Profil'],
            'description' => ['id' => 'Deskripsi video'],
            'url' => 'https://www.youtube.com/watch?v=LXb3EKWsInQ',
            'is_active' => true,
        ]);

        $response = $this->get('/');

        $response->assertOk();

        // JSON-LD School & WebSite
        $response->assertSee('"@type":"School"', false);
        $response->assertSee('"@type":"WebSite"', false);

        // Skip-to-content accessibility link & main landmark
        $response->assertSee('href="#main-content"', false);
        $response->assertSee('id="main-content"', false);

        // SSR H1 contains real title text (not empty)
        $response->assertSee('Selamat Datang di SMPN 1 Nusantara</h1>', false);

        // External news image URL NOT prefixed with /storage/
        $response->assertSee('src="https://images.pexels.com/photos/8617715/pexels-photo-8617715.jpeg"', false);
        $response->assertDontSee('/storage/https://', false);

        // Sambutan sanitized (no script XSS)
        $response->assertSee('<p>Selamat datang.</p>', false);
        $response->assertDontSee('<script>alert("xss")</script>', false);

        // Stats render SSR target numbers and do not use leaking x-effect setInterval
        $response->assertSee('>512</span>+', false);
        $response->assertDontSee('x-effect="if(shown', false);

        // Dynamic school name used instead of hardcoded SMPN 4 Kadupandak in stats/agenda/testimoni/WA
        $response->assertSee('kualitas pendidikan di SMPN 1 Nusantara', false);
        $response->assertSee('kalender akademik SMPN 1 Nusantara', false);
        $response->assertSee('orang tua tentang SMPN 1 Nusantara.', false);
        $response->assertSee('Panitia PPDB SMPN 1 Nusantara', false);

        // Gallery apostrophe not double-escaped with backslash
        $response->assertDontSee("Jum\\\\'at Bersih", false);

        // Video iframe has accessible title
        $response->assertSee('title="Video Profil"', false);

        // Mobile PPDB button uses high contrast dark text on yellow background
        $response->assertSee('data-testid="mobile-nav-ppdb-btn"', false);
        $response->assertSee('bg-[#F59E0B] hover:bg-[#D97706] text-[#0F172A] font-bold rounded-md', false);
    }

    public function test_homepage_sets_rtl_direction_when_arabic_locale_active(): void
    {
        $response = $this->withSession(['locale' => 'ar'])->get('/');
        $response->assertOk();
        $response->assertSee('<html lang="ar" dir="rtl"', false);
    }

    public function test_icon_helper_maps_legacy_fontawesome_classes_to_lucide(): void
    {
        $this->assertSame('lucide-star', IconHelper::lucide('fa-star'));
        $this->assertSame('lucide-laptop', IconHelper::lucide('fas fa-laptop'));
        $this->assertSame('lucide-book-open', IconHelper::lucide('book-open'));
        $this->assertSame('lucide-activity', IconHelper::lucide('', 'activity'));
        $this->assertSame('lucide-building-2', IconHelper::lucide('invalid icon!@#', 'building-2'));
    }

    public function test_agenda_orders_upcoming_nearest_first_and_completed_below_on_home_and_agenda_page(): void
    {
        Agenda::create([
            'title' => 'Agenda Selesai Lama',
            'date' => now()->subDays(10)->toDateString(),
            'time' => '08:00',
            'location' => 'Aula',
        ]);
        Agenda::create([
            'title' => 'Agenda Mendatang Jauh',
            'date' => now()->addDays(15)->toDateString(),
            'time' => '08:00',
            'location' => 'Aula',
        ]);
        Agenda::create([
            'title' => 'Agenda Selesai Baru',
            'date' => now()->subDays(2)->toDateString(),
            'time' => '08:00',
            'location' => 'Aula',
        ]);
        Agenda::create([
            'title' => 'Agenda Hari Ini',
            'date' => now()->toDateString(),
            'time' => '08:00',
            'location' => 'Aula',
        ]);

        $expectedOrder = [
            'Agenda Hari Ini',
            'Agenda Mendatang Jauh',
            'Agenda Selesai',
            'Agenda Selesai Baru',
            'Agenda Selesai Lama',
        ];

        $this->get('/agenda')->assertOk()->assertSeeInOrder($expectedOrder);
        $this->get('/')->assertOk()->assertSeeInOrder($expectedOrder);
    }
}
