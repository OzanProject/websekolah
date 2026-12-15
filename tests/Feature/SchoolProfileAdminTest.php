<?php

namespace Tests\Feature;

use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolProfileAdminTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_approved' => true,
        ]);
    }

    public function test_profile_edit_renders_tabs_without_duplicate_swal_or_unsafe_tinymce(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.profiles.edit'));

        $response->assertOk();
        $response->assertSee('id="profileTabs"', false);
        $response->assertSee('Sambutan Kepsek', false);
        $response->assertSee('Visi &amp; Misi', false);
        $response->assertDontSee("valid_elements: '*[*]'", false);
    }

    public function test_profile_update_accepts_kepsek_image_above_2mb_normalizes_wa_extracts_map_and_preserves_en_translations(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        $profile = SchoolProfile::create([
            'visi' => ['id' => 'Visi Lama', 'en' => 'Existing English Vision'],
            'misi' => ['id' => ['Misi Lama'], 'en' => ['Existing English Mission']],
            'sambutan_content' => ['id' => '<p>Lama</p>', 'en' => '<p>Existing English Greeting</p>'],
            'stat_student' => 100,
            'stat_teacher' => 10,
            'stat_class' => 5,
            'stat_achievement' => 2,
        ]);

        // 4 MB image (> 2048 KB old limit, <= 10240 KB new limit)
        $largePhoto = UploadedFile::fake()->image('kepsek.jpg', 1200, 1500)->size(4096);

        $response = $this->actingAs($admin)->put(route('admin.profiles.update'), [
            'visi' => ['id' => 'Visi Baru 2026'],
            'misi' => ['id' => ['Misi Pertama', '  ', 'Misi Kedua']],
            'stat_student' => 487,
            'stat_teacher' => 38,
            'stat_class' => 18,
            'stat_achievement' => 52,
            'kepsek_name' => 'Dr. Budi Santoso, M.Pd.',
            'kepsek_image' => $largePhoto,
            'sambutan_content' => ['id' => '<p>Halo semuanya</p><script>alert(1)</script>'],
            'contact_map' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12" width="600" height="450"></iframe>',
            'contact_whatsapp' => '0822-6010-1234',
        ]);

        $response->assertRedirect(route('admin.profiles.edit'));
        $response->assertSessionHas('success');

        $profile->refresh();

        // Updated ID & preserved EN translations
        $this->assertSame('Visi Baru 2026', $profile->getTranslation('visi', 'id'));
        $this->assertSame('Existing English Vision', $profile->getTranslation('visi', 'en'));
        $this->assertSame(['Misi Pertama', 'Misi Kedua'], $profile->getTranslation('misi', 'id'));
        $this->assertSame(['Existing English Mission'], $profile->getTranslation('misi', 'en'));
        $this->assertSame('<p>Existing English Greeting</p>', $profile->getTranslation('sambutan_content', 'en'));

        // Sambutan sanitized
        $this->assertStringContainsString('<p>Halo semuanya</p>', $profile->getTranslation('sambutan_content', 'id'));
        $this->assertStringNotContainsString('<script>', $profile->getTranslation('sambutan_content', 'id'));

        // Auto-extracted map URL & normalized WA number
        $this->assertSame('https://www.google.com/maps/embed?pb=!1m18!1m12', $profile->contact_map);
        $this->assertSame('6282260101234', $profile->contact_whatsapp);

        // Large kepsek image saved
        $this->assertNotNull($profile->kepsek_image);
        Storage::disk('public')->assertExists($profile->kepsek_image);
    }

    public function test_profile_update_rejects_untrusted_map_url_and_negative_stats(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->put(route('admin.profiles.update'), [
            'visi' => ['id' => 'Visi'],
            'stat_student' => -5,
            'stat_teacher' => 10,
            'stat_class' => 5,
            'stat_achievement' => 1,
            'contact_map' => 'https://evil.example.com/embed',
        ]);

        $response->assertSessionHasErrors(['stat_student', 'contact_map']);
    }
}
