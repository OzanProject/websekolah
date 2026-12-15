<?php

namespace Tests\Feature;

use App\Imports\AgendaImport;
use App\Imports\FormBuilderImport;
use App\Imports\GalleryImport;
use App\Imports\TestimonialImport;
use App\Imports\UserImport;
use App\Models\Agenda;
use App\Models\ContactMessage;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Ppdb;
use App\Models\SchoolProfile;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminModulesAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_approved' => true,
        ]);
    }

    public function test_general_settings_validates_urls_and_cleans_orphaned_slide_images(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('images/hero/old-slide.webp', 'old-image-bytes');

        SchoolProfile::create([
            'school_name' => 'SMPN 4 Kadupandak',
            'hero_slides' => [
                [
                    'tag' => 'Lama',
                    'title' => 'Slide Lama',
                    'desc' => 'Deskripsi',
                    'image' => 'images/hero/old-slide.webp',
                ],
                [
                    'tag' => 'External',
                    'title' => 'Slide Eksternal',
                    'desc' => 'Deskripsi',
                    'image' => 'https://images.unsplash.com/photo-1523240795612-9a054b0db644',
                ],
            ],
        ]);

        // Edit page should render external image URL directly without /storage/ prefix
        $this->actingAs($this->admin)
            ->get(route('admin.settings.general.edit'))
            ->assertOk()
            ->assertSee('https://images.unsplash.com/photo-1523240795612-9a054b0db644', false)
            ->assertDontSee('storage/https://', false);

        // Reject javascript: URL in hero button
        $this->actingAs($this->admin)
            ->put(route('admin.settings.general.update'), [
                'school_name' => 'SMPN 4 Kadupandak',
                'hero_btn1_url' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors('hero_btn1_url');

        // Upload new slide & remove old local slide -> old local slide must be deleted
        $newSlideImage = UploadedFile::fake()->image('hero.png', 1200, 675);
        $logoFile = UploadedFile::fake()->image('logo.png', 300, 300);

        $this->actingAs($this->admin)
            ->put(route('admin.settings.general.update'), [
                'school_name' => 'SMPN 4 Kadupandak Baru',
                'hero_btn1_text' => 'Daftar Sekarang',
                'hero_btn1_url' => '/pendaftaran',
                'school_logo' => $logoFile,
                'slides' => [
                    [
                        'tag' => 'Baru',
                        'title' => 'Slide Baru',
                        'desc' => 'Deskripsi Baru',
                        'old_image' => '',
                        'image' => $newSlideImage,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.settings.general.edit'));

        Storage::disk('public')->assertMissing('images/hero/old-slide.webp');

        $profile = SchoolProfile::first();
        $this->assertSame('SMPN 4 Kadupandak Baru', $profile->school_name);
        $this->assertNotNull($profile->school_logo);
        $this->assertCount(1, $profile->hero_slides);
        $this->assertNotEmpty($profile->hero_slides[0]['image']);
    }

    public function test_custom_pages_initializes_tinymce_sanitizes_xss_and_keeps_slug_stable(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.pages.create'))
            ->assertOk()
            ->assertSee("selector: '#content'", false)
            ->assertDontSee("valid_elements: '*[*]'", false);

        $this->actingAs($this->admin)
            ->post(route('admin.pages.store'), [
                'title' => 'Sejarah Sekolah',
                'content' => '<p>Halo</p><script>alert("xss")</script>',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.pages.index'));

        $page = Page::firstOrFail();
        $this->assertSame('sejarah-sekolah', $page->slug);
        $this->assertStringNotContainsString('<script>', $page->content);
        $this->assertStringContainsString('<p>Halo</p>', $page->content);

        // Editing title without changing slug preserves slug for SEO & nav links
        $this->actingAs($this->admin)
            ->put(route('admin.pages.update', $page), [
                'title' => 'Sejarah Lengkap Sekolah',
                'slug' => $page->slug,
                'content' => '<p>Diperbarui</p><img src="x" onerror="alert(1)">',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.pages.index'));

        $page->refresh();
        $this->assertSame('sejarah-sekolah', $page->slug);
        $this->assertStringNotContainsString('onerror', $page->content);

        // Public page renders cleanly without XSS
        $this->get(route('custom.page', $page->slug))
            ->assertOk()
            ->assertSee('Diperbarui')
            ->assertDontSee('onerror', false);
    }

    public function test_ppdb_settings_blocks_reserved_slugs_and_preserves_translations(): void
    {
        $profile = new SchoolProfile();
        $profile->ppdb_slug = 'pendaftaran';
        $profile->setTranslation('ppdb_title', 'id', 'Judul Lama');
        $profile->setTranslation('ppdb_title', 'en', 'Old English Title');
        $profile->save();

        // Reserved slug must be rejected
        $this->actingAs($this->admin)
            ->put(route('admin.settings.ppdb.update'), [
                'ppdb_slug' => 'admin',
                'ppdb_title' => 'Judul Baru',
            ])
            ->assertSessionHasErrors('ppdb_slug');

        // Valid update preserves EN translation
        $this->actingAs($this->admin)
            ->put(route('admin.settings.ppdb.update'), [
                'ppdb_active' => '1',
                'ppdb_slug' => 'spmb-2026',
                'ppdb_year' => '2026/2027',
                'ppdb_title' => 'Pendaftaran SPMB',
                'ppdb_button_text' => 'Daftar SPMB',
                'ppdb_description' => 'Silakan daftar.',
            ])
            ->assertRedirect(route('admin.settings.ppdb.edit'));

        $profile->refresh();
        $this->assertSame('spmb-2026', $profile->ppdb_slug);
        $this->assertSame('Pendaftaran SPMB', $profile->getTranslation('ppdb_title', 'id'));
        $this->assertSame('Old English Title', $profile->getTranslation('ppdb_title', 'en'));
    }

    public function test_form_builder_import_and_template_and_ppdb_show_view(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.form-builder.template'))
            ->assertOk();

        $import = new FormBuilderImport();
        $field = $import->model([
            'bagian' => 'Data Pribadi',
            'label_kolom' => 'Jenis Kelamin',
            'keterangan' => 'Pilih sesuai KK',
            'tipe' => 'select',
            'wajib' => 'Y',
            'opsi' => 'Laki-laki, Perempuan',
        ]);
        $this->assertInstanceOf(FormField::class, $field);
        $field->save();

        $this->assertDatabaseHas('form_sections', ['name' => 'Data Pribadi']);
        $this->assertDatabaseHas('form_fields', ['label' => 'Jenis Kelamin', 'type' => 'select']);

        // PPDB show view renders cleanly with webp preview support
        Storage::fake('public');
        Storage::disk('public')->put('ppdb/kk.webp', 'webp-bytes');

        $ppdb = Ppdb::create([
            'nomor' => 'PPDB-2026-0001',
            'status' => 'menunggu',
            'form_data' => ['nama' => 'Ani'],
            'requirements_data' => [
                1 => ['name' => 'Kartu Keluarga', 'file' => 'ppdb/kk.webp'],
            ],
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.ppdb.show', $ppdb->id))
            ->assertOk()
            ->assertSee('data-file-type="image"', false)
            ->assertSee('btn-preview-file', false);
    }

    public function test_users_prevents_last_active_admin_lockout_and_imports_roles(): void
    {
        // Last active admin cannot demote self to penulis
        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->admin), [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'role' => 'penulis',
                'is_approved' => '1',
            ])
            ->assertSessionHas('error');

        $this->admin->refresh();
        $this->assertSame('admin', $this->admin->role);

        // Logged-in admin cannot deactivate self
        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->admin), [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'role' => 'admin',
                'is_approved' => '0',
            ])
            ->assertSessionHas('error');

        $this->admin->refresh();
        $this->assertTrue((bool) $this->admin->is_approved);

        // UserImport supports Indonesian headers and role/status
        $import = new UserImport();
        $imported = $import->model([
            'nama' => 'Guru Penulis',
            'email' => 'guru@sekolah.sch.id',
            'peran' => 'penulis',
            'status' => '1',
            'password' => 'rahasia123',
        ]);
        $this->assertInstanceOf(User::class, $imported);
        $this->assertSame('penulis', $imported->role);
        $this->assertTrue((bool) $imported->is_approved);
    }

    public function test_videos_validates_youtube_url_and_preserves_translations(): void
    {
        // Non-YouTube URL must be rejected
        $this->actingAs($this->admin)
            ->post(route('admin.videos.store'), [
                'title' => ['id' => 'Video Profil'],
                'url' => 'https://example.com/not-youtube',
            ])
            ->assertSessionHasErrors('url');

        // Create valid video
        $video = new Video();
        $video->setTranslation('title', 'id', 'Video Lama');
        $video->setTranslation('title', 'en', 'Old Video');
        $video->url = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';
        $video->is_active = false;
        $video->save();

        // Updating ID title preserves EN translation
        $this->actingAs($this->admin)
            ->put(route('admin.videos.update', $video), [
                'title' => ['id' => 'Video Baru'],
                'description' => ['id' => 'Deskripsi Baru'],
                'url' => 'https://youtu.be/dQw4w9WgXcQ',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'));

        $video->refresh();
        $this->assertSame('Video Baru', $video->getTranslation('title', 'id'));
        $this->assertSame('Old Video', $video->getTranslation('title', 'en'));
        $this->assertTrue((bool) $video->is_active);
    }

    public function test_step5_imports_gallery_translations_messages_and_backups(): void
    {
        // Indonesian header fallback in TestimonialImport, GalleryImport, AgendaImport
        $t = (new TestimonialImport())->model(['nama' => 'Siti', 'peran' => 'Alumni', 'kutipan' => 'Mantap!']);
        $this->assertInstanceOf(Testimonial::class, $t);
        $this->assertSame('Siti', $t->name);

        $g = (new GalleryImport())->model(['judul' => 'Upacara Bendera']);
        $this->assertInstanceOf(Gallery::class, $g);
        $this->assertSame('Upacara Bendera', $g->getTranslation('title', 'id'));

        $a = (new AgendaImport())->model(['judul' => 'Rapat Komite', 'tanggal' => '2026-08-10', 'waktu' => '09:00', 'lokasi' => 'Aula']);
        $this->assertInstanceOf(Agenda::class, $a);
        $this->assertSame('Rapat Komite', $a->title);

        // Gallery update preserves EN translation
        $gallery = new Gallery();
        $gallery->setTranslation('title', 'id', 'Foto Lama');
        $gallery->setTranslation('title', 'en', 'Old Photo');
        $gallery->image_path = 'https://images.unsplash.com/photo-1523240795612-9a054b0db644';
        $gallery->save();

        $this->actingAs($this->admin)
            ->put(route('admin.galleries.update', $gallery), [
                'title' => ['id' => 'Foto Baru'],
            ])
            ->assertRedirect(route('admin.galleries.index'));

        $gallery->refresh();
        $this->assertSame('Foto Baru', $gallery->getTranslation('title', 'id'));
        $this->assertSame('Old Photo', $gallery->getTranslation('title', 'en'));

        // Contact messages markAllRead + show format
        $msg = ContactMessage::create([
            'name' => 'Wali Murid',
            'email' => 'wali@example.com',
            'subject' => 'Tanya PPDB',
            'message' => 'Kapan dibuka?',
            'is_read' => false,
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.messages.markAllRead'))
            ->assertRedirect(route('admin.messages.index'));

        $this->assertTrue((bool) $msg->fresh()->is_read);

        $this->actingAs($this->admin)
            ->get(route('admin.messages.show', $msg))
            ->assertOk()
            ->assertSee('WIB');

        // Backups index loads cleanly without duplicate SweetAlert2 CDN
        $backupRes = $this->actingAs($this->admin)->get(route('admin.backups.index'));
        $backupRes->assertOk();
        $this->assertSame(1, substr_count($backupRes->getContent(), 'cdn.jsdelivr.net/npm/sweetalert2@11'));
    }
}
