<?php

namespace Tests\Feature;

use App\Imports\FacilityImport;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FacilityAdminTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_approved' => true,
        ]);
    }

    public function test_facilities_index_returns_yajra_ajax_json_without_duplicate_swal(): void
    {
        $admin = $this->createAdmin();

        Facility::create([
            'title' => ['id' => 'Perpustakaan Digital'],
            'description' => ['id' => 'Koleksi e-book modern.'],
            'icon' => 'book-open',
            'image_path' => 'https://images.unsplash.com/photo-1541963463532-d68292c34b19?w=800&q=80',
        ]);

        // Index page must not reload duplicate SweetAlert2 CDN
        $pageRes = $this->actingAs($admin)->get(route('admin.facilities.index'));
        $pageRes->assertOk();
        $this->assertSame(1, substr_count($pageRes->getContent(), 'cdn.jsdelivr.net/npm/sweetalert2@11'));

        // Yajra AJAX JSON response
        $ajaxRes = $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('admin.facilities.index'));

        $ajaxRes->assertOk();
        $ajaxRes->assertJsonPath('recordsTotal', 1);
        $ajaxRes->assertJsonPath('data.0.title', 'Perpustakaan Digital');
        $this->assertStringContainsString('<img', (string) $ajaxRes->json('data.0.image'));
        $this->assertStringContainsString('<svg', (string) $ajaxRes->json('data.0.icon'));
    }

    public function test_facility_store_accepts_large_image_above_2mb_and_update_preserves_en_translations(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        $largeImg = UploadedFile::fake()->image('lab.jpg', 1200, 900)->size(4096);

        $this->actingAs($admin)->post(route('admin.facilities.store'), [
            'title' => ['id' => 'Lab IPA'],
            'description' => ['id' => 'Peralatan praktikum lengkap.'],
            'icon' => 'flask-conical',
            'image' => $largeImg,
        ])->assertRedirect(route('admin.facilities.index'));

        $facility = Facility::firstOrFail();
        $this->assertNotNull($facility->image_path);
        Storage::disk('public')->assertExists($facility->image_path);

        // Add EN translation then update ID only -> EN must be preserved
        $facility->setTranslation('title', 'en', 'Science Lab');
        $facility->setTranslation('description', 'en', 'Complete lab equipment.');
        $facility->save();

        $this->actingAs($admin)->put(route('admin.facilities.update', $facility), [
            'title' => ['id' => 'Laboratorium IPA Modern'],
            'description' => ['id' => 'Peralatan praktikum diperbarui.'],
            'icon' => 'flask-conical',
        ])->assertRedirect(route('admin.facilities.index'));

        $facility->refresh();
        $this->assertSame('Laboratorium IPA Modern', $facility->getTranslation('title', 'id'));
        $this->assertSame('Science Lab', $facility->getTranslation('title', 'en'));
        $this->assertSame('Complete lab equipment.', $facility->getTranslation('description', 'en'));
    }

    public function test_facility_import_supports_indonesian_and_english_headers_with_icon(): void
    {
        $importer = new FacilityImport();

        $fromId = $importer->model([
            'nama' => 'Masjid Sekolah',
            'deskripsi' => 'Tempat ibadah luas.',
            'ikon' => 'fa-mosque',
        ]);
        $this->assertInstanceOf(Facility::class, $fromId);
        $this->assertSame('Masjid Sekolah', $fromId->getTranslation('title', 'id'));
        $this->assertSame('Tempat ibadah luas.', $fromId->getTranslation('description', 'id'));
        $this->assertSame('landmark', $fromId->icon);

        $fromEn = $importer->model([
            'title' => 'Lab Komputer',
            'description' => '40 PC',
            'icon' => 'monitor',
        ]);
        $this->assertInstanceOf(Facility::class, $fromEn);
        $this->assertSame('monitor', $fromEn->icon);

        $this->assertNull($importer->model(['title' => '']));
    }

    public function test_facility_bulk_destroy_removes_records_and_files(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        Storage::disk('public')->put('facilities/f1.webp', 'dummy');
        $f1 = Facility::create(['title' => ['id' => 'F1'], 'image_path' => 'facilities/f1.webp']);
        $f2 = Facility::create(['title' => ['id' => 'F2'], 'image_path' => 'https://example.com/f2.jpg']);

        $this->actingAs($admin)->postJson(route('admin.facilities.bulkDestroy'), [
            'ids' => [$f1->id],
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseMissing('facilities', ['id' => $f1->id]);
        Storage::disk('public')->assertMissing('facilities/f1.webp');
        $this->assertDatabaseHas('facilities', ['id' => $f2->id]);
    }
}
