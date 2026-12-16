<?php

namespace Tests\Feature;

use App\Models\FormField;
use App\Models\FormRequirement;
use App\Models\FormSection;
use App\Models\Ppdb;
use App\Models\SchoolProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpdbPublicBestPracticeTest extends TestCase
{
    use RefreshDatabase;

    private function seedPpdbForm(): array
    {
        $profile = SchoolProfile::create([
            'school_name' => 'SMPN 4 Kadupandak',
            'ppdb_active' => true,
            'ppdb_slug' => 'pendaftaran',
            'ppdb_title' => ['id' => 'Formulir Pendaftaran PPDB'],
            'ppdb_year' => '2026/2027',
            'ppdb_description' => ['id' => 'Silakan lengkapi data calon siswa.'],
        ]);

        $section = FormSection::create([
            'name' => 'Data Calon Siswa',
            'order_weight' => 1,
            'is_active' => true,
        ]);

        $nameField = FormField::create([
            'form_section_id' => $section->id,
            'label' => 'Nama Lengkap',
            'name' => 'nama_lengkap',
            'type' => 'text',
            'is_required' => true,
            'is_active' => true,
            'order_weight' => 1,
        ]);

        $phoneField = FormField::create([
            'form_section_id' => $section->id,
            'label' => 'Nomor HP',
            'name' => 'nomor_hp',
            'type' => 'number',
            'is_required' => true,
            'is_active' => true,
            'order_weight' => 2,
        ]);

        $genderField = FormField::create([
            'form_section_id' => $section->id,
            'label' => 'Jenis Kelamin',
            'name' => 'jenis_kelamin',
            'type' => 'select',
            'options' => ['Laki-laki', 'Perempuan'],
            'is_required' => true,
            'is_active' => true,
            'order_weight' => 3,
        ]);

        $requirement = FormRequirement::create([
            'name' => 'Kartu Keluarga',
            'is_required' => true,
            'order_weight' => 1,
        ]);

        return [$profile, $section, $requirement];
    }

    public function test_ppdb_page_renders_seo_title_lucide_icons_and_accessible_inputs(): void
    {
        $this->seedPpdbForm();

        $res = $this->get(route('ppdb.create'));

        $res->assertOk()
            ->assertSee('<title> Formulir Pendaftaran PPDB | SMPN 4 Kadupandak </title>', false)
            ->assertSee('for="field_nama_lengkap"', false)
            ->assertSee('inputmode="numeric"', false)
            ->assertDontSee('fas fa-', false)
            ->assertDontSee('.innerHTML =', false);
    }

    public function test_ppdb_store_validates_select_options_preserves_leading_zeros_strips_unknown_keys_and_accepts_webp(): void
    {
        Storage::fake('public');
        [, , $req] = $this->seedPpdbForm();

        // Reject invalid select option & non-numeric phone
        $this->post(route('ppdb.store'), [
            'fields' => [
                'nama_lengkap' => 'Ahmad',
                'nomor_hp' => '0812abc',
                'jenis_kelamin' => 'Tidak Valid',
            ],
            'req_' . $req->id => UploadedFile::fake()->image('kk.png', 400, 300),
        ])->assertSessionHasErrors(['fields.nomor_hp', 'fields.jenis_kelamin']);

        // Valid submission with leading zero & webp image & extra injected key
        $this->post(route('ppdb.store'), [
            'fields' => [
                'nama_lengkap' => '  Ahmad Fauzi  ',
                'nomor_hp' => '081234567890',
                'jenis_kelamin' => 'Laki-laki',
                'injected_key' => 'evil_value',
            ],
            'req_' . $req->id => UploadedFile::fake()->image('kk.png', 600, 400),
        ])->assertRedirect(route('ppdb.create'))
            ->assertSessionHas('success', true);

        $ppdb = Ppdb::firstOrFail();
        $this->assertSame('Ahmad Fauzi', $ppdb->form_data['nama_lengkap']);
        $this->assertSame('081234567890', $ppdb->form_data['nomor_hp']);
        $this->assertArrayNotHasKey('injected_key', $ppdb->form_data);
        $this->assertNotEmpty($ppdb->requirements_data[$req->id]['file']);
        Storage::disk('public')->assertExists($ppdb->requirements_data[$req->id]['file']);
    }

    public function test_ppdb_check_status_uses_prg_normalizes_nomor_and_preserves_edit_mode_on_validation_error(): void
    {
        [, , $req] = $this->seedPpdbForm();

        $ppdb = Ppdb::create([
            'nomor' => 'PPDB-2026-0001',
            'status' => 'ditolak',
            'pesan_status' => 'Nomor HP salah',
            'form_data' => [
                'nama_lengkap' => 'Siti Rahma',
                'nomor_hp' => '081200000000',
                'jenis_kelamin' => 'Perempuan',
            ],
            'requirements_data' => [
                $req->id => ['name' => 'Kartu Keluarga', 'file' => 'ppdb/requirements/old.webp'],
            ],
        ]);

        // Lowercase + whitespace nomor still resolves and redirects (PRG)
        $checkRes = $this->post(route('ppdb.check-status'), [
            'nomor' => '  ppdb-2026-0001  ',
        ]);

        $checkRes->assertRedirect(route('ppdb.create'))
            ->assertSessionHas('check_result', true)
            ->assertSessionHas('ppdb_status', 'ditolak')
            ->assertSessionHas('ppdb_nomor', 'PPDB-2026-0001');

        // Follow redirect to GET page shows result & edit button
        $this->get(route('ppdb.create'))
            ->assertOk()
            ->assertSee('PPDB-2026-0001')
            ->assertSee('Nomor HP salah')
            ->assertSee('name="edit_nomor" value="PPDB-2026-0001"', false);

        // If validation fails while editing, GET page must STILL retain edit_nomor hidden input
        $failedEdit = $this->from(route('ppdb.create'))->post(route('ppdb.store'), [
            'edit_nomor' => 'PPDB-2026-0001',
            'fields' => [
                'nama_lengkap' => 'Siti Rahma',
                'nomor_hp' => 'bukan-angka',
                'jenis_kelamin' => 'Perempuan',
            ],
        ]);

        $failedEdit->assertRedirect(route('ppdb.create'))
            ->assertSessionHasErrors('fields.nomor_hp');

        $this->get(route('ppdb.create'))
            ->assertOk()
            ->assertSee('name="edit_nomor" value="PPDB-2026-0001"', false);
    }
}
