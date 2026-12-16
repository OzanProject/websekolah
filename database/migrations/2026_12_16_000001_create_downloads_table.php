<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('downloads', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 100)->default('Umum')->index();
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('file_extension', 20)->index();
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->unsignedBigInteger('download_count')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Automatically append "Unduhan" to existing header_navigations if not present yet
        if (Schema::hasTable('school_profiles')) {
            $profiles = DB::table('school_profiles')->select('id', 'header_navigations')->get();
            foreach ($profiles as $profile) {
                if (empty($profile->header_navigations)) {
                    continue;
                }
                $navs = json_decode($profile->header_navigations, true);
                if (!is_array($navs) || count($navs) === 0) {
                    continue;
                }

                $hasDownload = false;
                foreach ($navs as $item) {
                    $url = (string) ($item['url'] ?? '');
                    if (str_contains($url, '/unduhan')) {
                        $hasDownload = true;
                        break;
                    }
                    if (!empty($item['children']) && is_array($item['children'])) {
                        foreach ($item['children'] as $child) {
                            if (str_contains((string) ($child['url'] ?? ''), '/unduhan')) {
                                $hasDownload = true;
                                break 2;
                            }
                        }
                    }
                }

                if (!$hasDownload) {
                    // Insert right before "Kontak" if present, otherwise append at end
                    $inserted = false;
                    $newNavs = [];
                    foreach ($navs as $item) {
                        $url = strtolower((string) ($item['url'] ?? ''));
                        if (!$inserted && (str_ends_with($url, '/kontak') || str_ends_with($url, '#contact'))) {
                            $newNavs[] = ['title' => 'Unduhan', 'url' => '/unduhan', 'is_dropdown' => false];
                            $inserted = true;
                        }
                        $newNavs[] = $item;
                    }
                    if (!$inserted) {
                        $newNavs[] = ['title' => 'Unduhan', 'url' => '/unduhan', 'is_dropdown' => false];
                    }

                    DB::table('school_profiles')
                        ->where('id', $profile->id)
                        ->update(['header_navigations' => json_encode($newNavs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('downloads');
    }
};
