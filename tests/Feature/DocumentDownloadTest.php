<?php

namespace Tests\Feature;

use App\Models\Download;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentDownloadTest extends TestCase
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

    public function test_admin_can_upload_valid_documents_to_private_storage_and_public_can_download_safely(): void
    {
        Storage::fake('local');

        $pdfFile = UploadedFile::fake()->createWithContent('Brosur PPDB 2026.pdf', "%PDF-1.4\n%sample pdf content");

        $this->actingAs($this->admin)
            ->post(route('admin.downloads.store'), [
                'title' => 'Brosur PPDB 2026/2027',
                'category' => 'PPDB',
                'description' => 'Informasi lengkap syarat dan jadwal pendaftaran.',
                'is_active' => '1',
                'file' => $pdfFile,
            ])
            ->assertRedirect(route('admin.downloads.index'));

        $doc = Download::firstOrFail();
        $this->assertSame('brosur-ppdb-20262027', $doc->slug);
        $this->assertSame('pdf', $doc->file_extension);
        $this->assertStringStartsWith('downloads/', $doc->file_path);
        $this->assertStringNotContainsString('Brosur', $doc->file_path);
        Storage::disk('local')->assertExists($doc->file_path);

        // Public index page renders SEO CollectionPage JSON-LD & filters work
        $this->get(route('downloads.index', ['tipe' => 'pdf', 'kategori' => 'PPDB', 'q' => 'Brosur']))
            ->assertOk()
            ->assertSee('Brosur PPDB 2026/2027')
            ->assertSee('"@type":"CollectionPage"', false);

        // Public detail SEO landing page renders DigitalDocument JSON-LD
        $this->get(route('downloads.show', $doc->slug))
            ->assertOk()
            ->assertSee('Brosur PPDB 2026/2027')
            ->assertSee('"@type":"DigitalDocument"', false)
            ->assertSee('rel="nofollow"', false);

        // Public file download serves with strict security headers and increments counter
        $downloadRes = $this->get(route('downloads.file', $doc->slug));
        $downloadRes->assertOk();
        $downloadRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $downloadRes->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString('attachment', (string) $downloadRes->headers->get('Content-Disposition'));
        $this->assertSame(1, $doc->fresh()->download_count);

        // Sitemap includes /unduhan and active document
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(route('downloads.index'), false)
            ->assertSee(route('downloads.show', $doc->slug), false);
    }

    public function test_upload_blocks_dangerous_extensions_double_extensions_and_embedded_scripts(): void
    {
        Storage::fake('local');

        // 1. Disallowed executable/web extension (.html) blocked
        $htmlFile = UploadedFile::fake()->createWithContent('page.html', '<html><body>Hello</body></html>');
        $this->actingAs($this->admin)
            ->post(route('admin.downloads.store'), [
                'title' => 'Blocked HTML',
                'category' => 'Umum',
                'file' => $htmlFile,
            ])
            ->assertSessionHasErrors('file');

        // 2. Double extension (.php.pdf) blocked
        $doubleExt = UploadedFile::fake()->createWithContent('doc.php.pdf', "%PDF-1.4\nhello");
        $this->actingAs($this->admin)
            ->post(route('admin.downloads.store'), [
                'title' => 'Double Ext',
                'category' => 'Umum',
                'file' => $doubleExt,
            ])
            ->assertSessionHasErrors('file');

        // 3. Embedded script tag inside .txt blocked
        $scriptTxt = UploadedFile::fake()->createWithContent('notes.txt', '<script>console.log(1)</script>');
        $this->actingAs($this->admin)
            ->post(route('admin.downloads.store'), [
                'title' => 'Embedded Script',
                'category' => 'Umum',
                'file' => $scriptTxt,
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('downloads', 0);
    }

    public function test_draft_document_is_blocked_from_public_and_sitemap_but_downloadable_by_admin(): void
    {
        Storage::fake('local');

        $txtFile = UploadedFile::fake()->createWithContent('draft-jadwal.txt', 'Jadwal ujian sementara');
        $this->actingAs($this->admin)
            ->post(route('admin.downloads.store'), [
                'title' => 'Draft Jadwal Ujian',
                'category' => 'Akademik',
                'file' => $txtFile,
            ])
            ->assertRedirect(route('admin.downloads.index'));

        $doc = Download::firstOrFail();
        $this->assertFalse($doc->is_active);

        // Public detail & file download return 404
        $this->get(route('downloads.show', $doc->slug))->assertNotFound();
        $this->get(route('downloads.file', $doc->slug))->assertNotFound();

        // Excluded from sitemap
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee(route('downloads.show', $doc->slug), false);

        // Admin can still verify/download draft
        $this->actingAs($this->admin)
            ->get(route('admin.downloads.file', $doc->id))
            ->assertOk();
    }

    public function test_replacing_and_deleting_document_cleans_up_private_files(): void
    {
        Storage::fake('local');

        $firstFile = UploadedFile::fake()->createWithContent('v1.txt', 'Versi satu');
        $this->actingAs($this->admin)
            ->post(route('admin.downloads.store'), [
                'title' => 'Tata Tertib Siswa',
                'category' => 'Tata Tertib',
                'is_active' => '1',
                'file' => $firstFile,
            ]);

        $doc = Download::firstOrFail();
        $oldPath = $doc->file_path;
        Storage::disk('local')->assertExists($oldPath);

        // Update with a new file -> old file deleted, slug remains stable
        $secondFile = UploadedFile::fake()->createWithContent('v2.txt', 'Versi dua');
        $this->actingAs($this->admin)
            ->put(route('admin.downloads.update', $doc->id), [
                'title' => 'Tata Tertib Siswa Revisi',
                'slug' => $doc->slug,
                'category' => 'Tata Tertib',
                'is_active' => '1',
                'file' => $secondFile,
            ])
            ->assertRedirect(route('admin.downloads.index'));

        $doc->refresh();
        $this->assertSame('tata-tertib-siswa', $doc->slug);
        $this->assertNotSame($oldPath, $doc->file_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($doc->file_path);

        // Destroy removes physical file too
        $newPath = $doc->file_path;
        $this->actingAs($this->admin)
            ->delete(route('admin.downloads.destroy', $doc->id))
            ->assertRedirect(route('admin.downloads.index'));

        Storage::disk('local')->assertMissing($newPath);
        $this->assertDatabaseCount('downloads', 0);
    }
}
