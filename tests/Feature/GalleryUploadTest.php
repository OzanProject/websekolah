<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_batch_json_upload_preserves_sequential_numbering_and_flashes_on_last_batch(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true]);

        $batch1 = $this->actingAs($admin)->postJson(route('admin.galleries.store'), [
            'title' => ['id' => 'Lomba Pramuka'],
            'start_index' => 1,
            'total_count' => 3,
            'is_last_batch' => false,
            'images' => [
                UploadedFile::fake()->image('foto1.jpg', 400, 300),
                UploadedFile::fake()->image('foto2.png', 400, 300),
            ],
        ]);

        $batch1->assertOk()->assertJson([
            'success' => true,
            'uploaded' => 2,
        ]);

        $batch2 = $this->actingAs($admin)->postJson(route('admin.galleries.store'), [
            'title' => ['id' => 'Lomba Pramuka'],
            'start_index' => 3,
            'total_count' => 3,
            'is_last_batch' => true,
            'images' => [
                UploadedFile::fake()->image('foto3.jpg', 400, 300),
            ],
        ]);

        $batch2->assertOk()->assertJson([
            'success' => true,
            'uploaded' => 1,
        ]);
        $batch2->assertSessionHas('success', '3 Foto galeri berhasil ditambahkan');

        $titles = Gallery::orderBy('id')->get()->map(fn ($g) => $g->getTranslation('title', 'id'))->all();
        $this->assertSame(['Lomba Pramuka 1', 'Lomba Pramuka 2', 'Lomba Pramuka 3'], $titles);
    }

    public function test_post_too_large_exception_returns_friendly_response_for_json_and_web(): void
    {
        Route::post('/_test/post-too-large', function () {
            throw new PostTooLargeException('The POST data is too large.');
        })->middleware('web');

        $jsonRes = $this->postJson('/_test/post-too-large');
        $jsonRes->assertStatus(413)->assertJsonStructure(['message']);

        $webRes = $this->from('/admin/galleries/create')->post('/_test/post-too-large');
        $webRes->assertRedirect('/admin/galleries/create')->assertSessionHas('error');
    }
}
