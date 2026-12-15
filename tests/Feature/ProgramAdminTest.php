<?php

namespace Tests\Feature;

use App\Imports\ProgramImport;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramAdminTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_approved' => true,
        ]);
    }

    public function test_programs_index_returns_yajra_datatables_ajax_json_with_svg_icon(): void
    {
        $admin = $this->createAdmin();

        Program::create([
            'title' => ['id' => 'Tahfidz Quran'],
            'description' => ['id' => 'Program menghafal Al-Quran minimal 1 juz per tahun.'],
            'icon' => 'book-open',
        ]);

        $response = $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('admin.programs.index'));

        $response->assertOk();
        $response->assertJsonPath('recordsTotal', 1);
        $response->assertJsonPath('data.0.title', 'Tahfidz Quran');
        $this->assertStringContainsString('<svg', (string) $response->json('data.0.icon'));
        $this->assertStringContainsString('book-open', (string) $response->json('data.0.icon'));
    }

    public function test_program_store_requires_description_id(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('admin.programs.store'), [
            'title' => ['id' => 'Kelas Sains'],
            'description' => ['id' => ''],
            'icon' => 'flask-conical',
        ])->assertSessionHasErrors('description.id');
    }

    public function test_program_edit_shows_languages_icon_and_update_preserves_en_translations(): void
    {
        $admin = $this->createAdmin();

        // Seed program with both ID and EN translations
        $program = Program::create([
            'title' => ['id' => 'Bilingual Lama', 'en' => 'Bilingual Class'],
            'description' => ['id' => 'Deskripsi Lama', 'en' => 'English description'],
            'icon' => 'languages',
        ]);

        // Edit page includes 'languages' icon option selected
        $this->actingAs($admin)
            ->get(route('admin.programs.edit', $program))
            ->assertOk()
            ->assertSee('value="languages" selected', false);

        // Update ID only must preserve EN translations
        $this->actingAs($admin)->put(route('admin.programs.update', $program), [
            'title' => ['id' => 'Bilingual Baru'],
            'description' => ['id' => 'Deskripsi Baru'],
            'icon' => 'languages',
        ])->assertRedirect(route('admin.programs.index'));

        $program->refresh();
        $this->assertSame('Bilingual Baru', $program->getTranslation('title', 'id'));
        $this->assertSame('Bilingual Class', $program->getTranslation('title', 'en'));
        $this->assertSame('Deskripsi Baru', $program->getTranslation('description', 'id'));
        $this->assertSame('English description', $program->getTranslation('description', 'en'));
    }

    public function test_program_import_supports_indonesian_and_english_headers_and_normalizes_icons(): void
    {
        $importer = new ProgramImport();

        $fromId = $importer->model([
            'judul' => 'Pramuka Garuda',
            'deskripsi' => 'Pembinaan karakter siswa.',
            'ikon' => 'fa-award',
        ]);
        $this->assertInstanceOf(Program::class, $fromId);
        $this->assertSame('Pramuka Garuda', $fromId->getTranslation('title', 'id'));
        $this->assertSame('Pembinaan karakter siswa.', $fromId->getTranslation('description', 'id'));
        $this->assertSame('award', $fromId->icon);

        $fromEn = $importer->model([
            'title' => 'Robotik',
            'description' => 'Kelas robotika.',
            'icon' => 'fa-robot',
        ]);
        $this->assertInstanceOf(Program::class, $fromEn);
        $this->assertSame('cpu', $fromEn->icon);

        $this->assertNull($importer->model(['title' => '   ']));
    }

    public function test_program_bulk_destroy_deletes_selected_records(): void
    {
        $admin = $this->createAdmin();

        $p1 = Program::create(['title' => ['id' => 'P1'], 'description' => ['id' => 'D1'], 'icon' => 'star']);
        $p2 = Program::create(['title' => ['id' => 'P2'], 'description' => ['id' => 'D2'], 'icon' => 'star']);
        $p3 = Program::create(['title' => ['id' => 'P3'], 'description' => ['id' => 'D3'], 'icon' => 'star']);

        $this->actingAs($admin)->postJson(route('admin.programs.bulkDestroy'), [
            'ids' => [$p1->id, $p2->id],
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseMissing('programs', ['id' => $p1->id]);
        $this->assertDatabaseMissing('programs', ['id' => $p2->id]);
        $this->assertDatabaseHas('programs', ['id' => $p3->id]);
    }
}
