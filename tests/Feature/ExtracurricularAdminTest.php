<?php

namespace Tests\Feature;

use App\Models\Extracurricular;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExtracurricularAdminTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_approved' => true,
        ]);
    }

    public function test_extracurriculars_index_returns_yajra_ajax_json_without_duplicate_swal(): void
    {
        $admin = $this->createAdmin();

        Extracurricular::create([
            'name' => ['id' => 'Pramuka'],
            'description' => ['id' => 'Kegiatan kepanduan siswa.'],
            'icon' => 'tent',
            'image_path' => 'https://images.unsplash.com/photo-1504280327332-9472ff3cbbe8?w=800&q=80',
        ]);

        $pageRes = $this->actingAs($admin)->get(route('admin.extracurriculars.index'));
        $pageRes->assertOk();
        $this->assertSame(1, substr_count($pageRes->getContent(), 'cdn.jsdelivr.net/npm/sweetalert2@11'));

        $ajaxRes = $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('admin.extracurriculars.index'));

        $ajaxRes->assertOk();
        $ajaxRes->assertJsonPath('recordsTotal', 1);
        $ajaxRes->assertJsonPath('data.0.name', 'Pramuka');
        $this->assertStringContainsString('<img', (string) $ajaxRes->json('data.0.image'));
        $this->assertStringContainsString('<svg', (string) $ajaxRes->json('data.0.icon'));
    }

    public function test_extracurricular_store_accepts_large_image_above_2mb_and_update_preserves_en_translations(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        $largeImg = UploadedFile::fake()->image('pramuka.jpg', 1200, 900)->size(4096);

        $this->actingAs($admin)->post(route('admin.extracurriculars.store'), [
            'name' => ['id' => 'Pramuka'],
            'description' => ['id' => 'Pembinaan kemandirian siswa.'],
            'icon' => 'tent',
            'image' => $largeImg,
        ])->assertRedirect(route('admin.extracurriculars.index'));

        $item = Extracurricular::firstOrFail();
        $this->assertNotNull($item->image_path);
        Storage::disk('public')->assertExists($item->image_path);

        // Add EN translation then update ID only -> EN must be preserved
        $item->setTranslation('name', 'en', 'Scouts');
        $item->setTranslation('description', 'en', 'Student leadership activity.');
        $item->save();

        // Edit page uses valid HTML IDs and curated icon select
        $this->actingAs($admin)
            ->get(route('admin.extracurriculars.edit', $item))
            ->assertOk()
            ->assertSee('id="name_id"', false)
            ->assertSee('value="tent" selected', false);

        $this->actingAs($admin)->put(route('admin.extracurriculars.update', $item), [
            'name' => ['id' => 'Pramuka Garuda'],
            'description' => ['id' => 'Pembinaan karakter tingkat Garuda.'],
            'icon' => 'tent',
        ])->assertRedirect(route('admin.extracurriculars.index'));

        $item->refresh();
        $this->assertSame('Pramuka Garuda', $item->getTranslation('name', 'id'));
        $this->assertSame('Scouts', $item->getTranslation('name', 'en'));
        $this->assertSame('Student leadership activity.', $item->getTranslation('description', 'en'));
    }

    public function test_extracurricular_bulk_destroy_removes_records_and_files(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        Storage::disk('public')->put('extracurriculars/e1.webp', 'dummy');
        $e1 = Extracurricular::create(['name' => ['id' => 'E1'], 'description' => ['id' => 'D1'], 'image_path' => 'extracurriculars/e1.webp']);
        $e2 = Extracurricular::create(['name' => ['id' => 'E2'], 'description' => ['id' => 'D2'], 'image_path' => 'https://example.com/e2.jpg']);

        $this->actingAs($admin)->postJson(route('admin.extracurriculars.bulkDestroy'), [
            'ids' => [$e1->id],
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseMissing('extracurriculars', ['id' => $e1->id]);
        Storage::disk('public')->assertMissing('extracurriculars/e1.webp');
        $this->assertDatabaseHas('extracurriculars', ['id' => $e2->id]);
    }
}
