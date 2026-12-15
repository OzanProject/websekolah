<?php

namespace Tests\Feature;

use App\Models\FormField;
use App\Models\FormSection;
use App\Models\Ppdb;
use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private function seedActivePpdbSetup(): array
    {
        $profile = SchoolProfile::create([
            'school_name' => 'SMPN Test',
            'ppdb_active' => true,
            'ppdb_slug' => 'pendaftaran',
            'stat_student' => 100,
            'stat_teacher' => 10,
            'stat_class' => 5,
            'stat_achievement' => 3,
        ]);

        $section = FormSection::create([
            'name' => 'Data Siswa',
            'order_weight' => 1,
            'is_active' => true,
        ]);

        $field = FormField::create([
            'form_section_id' => $section->id,
            'label' => 'Nama Lengkap',
            'name' => 'nama_lengkap',
            'type' => 'text',
            'is_required' => true,
            'is_active' => true,
            'is_featured' => true,
            'order_weight' => 1,
        ]);

        return [$profile, $section, $field];
    }

    public function test_ppdb_store_redirects_to_dynamic_route_and_prevents_duplicate_nomor_after_deletion(): void
    {
        $this->seedActivePpdbSetup();

        $res1 = $this->post(route('ppdb.store'), [
            'fields' => ['nama_lengkap' => 'Budi Satu'],
        ]);

        $res1->assertRedirect(route('ppdb.create'));
        $res1->assertSessionHas('success', true);

        $first = Ppdb::firstOrFail();
        $year = now()->year;
        $this->assertSame("PPDB-{$year}-0001", $first->nomor);

        $res2 = $this->post(route('ppdb.store'), [
            'fields' => ['nama_lengkap' => 'Budi Dua'],
        ]);
        $res2->assertRedirect(route('ppdb.create'));

        // Delete the first record so count() becomes 1, then submit a third record
        $first->delete();

        $res3 = $this->post(route('ppdb.store'), [
            'fields' => ['nama_lengkap' => 'Budi Tiga'],
        ]);
        $res3->assertRedirect(route('ppdb.create'));

        $third = Ppdb::orderByDesc('id')->firstOrFail();
        $this->assertSame("PPDB-{$year}-0003", $third->nomor);
    }

    public function test_ppdb_store_blocks_submission_when_ppdb_inactive(): void
    {
        [$profile] = $this->seedActivePpdbSetup();
        $profile->update(['ppdb_active' => false]);

        $res = $this->post(route('ppdb.store'), [
            'fields' => ['nama_lengkap' => 'Budi Tertutup'],
        ]);

        $res->assertRedirect(route('ppdb.create'));
        $res->assertSessionHasErrors('ppdb');
        $this->assertDatabaseCount('ppdbs', 0);
    }

    public function test_ppdb_edit_mode_only_allows_rejected_status(): void
    {
        $this->seedActivePpdbSetup();

        $ppdb = Ppdb::create([
            'nomor' => 'PPDB-' . now()->year . '-0001',
            'status' => 'diterima',
            'form_data' => ['nama_lengkap' => 'Nama Awal'],
            'requirements_data' => [],
        ]);

        // Attempt to tamper with accepted registration
        $blocked = $this->post(route('ppdb.store'), [
            'edit_nomor' => $ppdb->nomor,
            'fields' => ['nama_lengkap' => 'Nama Diubah Paksa'],
        ]);
        $blocked->assertSessionHasErrors('edit_nomor');
        $this->assertSame('Nama Awal', $ppdb->fresh()->form_data['nama_lengkap']);

        // When rejected, editing is allowed and resets status to menunggu
        $ppdb->update(['status' => 'ditolak', 'pesan_status' => 'Perbaiki nama']);

        $allowed = $this->post(route('ppdb.store'), [
            'edit_nomor' => $ppdb->nomor,
            'fields' => ['nama_lengkap' => 'Nama Perbaikan'],
        ]);
        $allowed->assertRedirect(route('ppdb.create'));
        $allowed->assertSessionHas('is_edit', true);

        $updated = $ppdb->fresh();
        $this->assertSame('Nama Perbaikan', $updated->form_data['nama_lengkap']);
        $this->assertSame('menunggu', $updated->status);
        $this->assertNull($updated->pesan_status);
    }

    public function test_admin_dashboard_shows_dynamic_ppdb_data_and_hides_admin_cards_for_penulis(): void
    {
        $this->seedActivePpdbSetup();

        Ppdb::create([
            'nomor' => 'PPDB-' . now()->year . '-0001',
            'status' => 'menunggu',
            'form_data' => ['nama_lengkap' => 'Siti Aminah'],
            'requirements_data' => [],
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true]);
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('Total Pendaftar PPDB');

        $penulis = User::factory()->create(['role' => 'penulis', 'is_approved' => true]);
        $this->actingAs($penulis)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Total Pendaftar PPDB')
            ->assertDontSee('Siti Aminah')
            ->assertSee('Total Berita');
    }

    public function test_backup_controller_blocks_path_traversal(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true]);

        $this->actingAs($admin)
            ->post(route('admin.backups.restore'), ['filename' => '../../.env'])
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->get(route('admin.backups.download', ['filename' => 'not_a_sql.txt']))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->delete(route('admin.backups.destroy', ['filename' => '..\\..\\composer.json']))
            ->assertSessionHas('error');
    }

    public function test_sitemap_includes_ekstrakurikuler_and_active_ppdb_route(): void
    {
        $this->seedActivePpdbSetup();

        $res = $this->get('/sitemap.xml');
        $res->assertOk()
            ->assertSee(url('/ekstrakurikuler'), false)
            ->assertSee(route('ppdb.create'), false);
    }
}
