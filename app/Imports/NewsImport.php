<?php

namespace App\Imports;

use App\Models\Category;
use App\Models\News;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class NewsImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $title = trim((string) ($row['title'] ?? $row['judul'] ?? ''));

        if ($title === '') {
            return null;
        }

        $content = (string) ($row['content'] ?? $row['konten'] ?? '-');
        $date = trim((string) ($row['date'] ?? $row['tanggal'] ?? ''));
        $categoryName = trim((string) ($row['category'] ?? $row['kategori'] ?? ''));

        $categoryId = null;
        if ($categoryName !== '') {
            $category = Category::firstOrCreate(
                ['slug' => Str::slug($categoryName)],
                ['name' => $categoryName]
            );
            $categoryId = $category->id;
        }

        $baseSlug = Str::slug($title) ?: 'berita';
        $slug = $baseSlug;
        $counter = 2;
        while (News::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return new News([
            'title'       => ['id' => $title],
            'slug'        => $slug,
            'content'     => ['id' => HtmlSanitizer::clean($content)],
            'date'        => $date !== '' ? $date : now()->format('Y-m-d'),
            'category_id' => $categoryId,
            'author_id'   => auth()->id(),
        ]);
    }
}
