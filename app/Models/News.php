<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class News extends Model
{
    use HasFactory, HasTranslations;

    public $translatable = ['title', 'content'];

    protected $fillable = [
        'title',
        'slug',
        'content',
        'image',
        'date',
        'category_id',
        'author_id'
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function getImageUrlAttribute(): string
    {
        if (!$this->image) {
            return 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?w=1200&q=80';
        }

        return filter_var($this->image, FILTER_VALIDATE_URL)
            ? $this->image
            : asset('storage/' . ltrim($this->image, '/'));
    }

    public function getExcerptAttribute(): string
    {
        $plain = html_entity_decode(strip_tags((string) $this->content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/\s+/u', ' ', $plain));
    }

    public function getReadingTimeAttribute(): int
    {
        $words = preg_split('/\s+/u', $this->excerpt, -1, PREG_SPLIT_NO_EMPTY);
        return max(1, (int) ceil(count($words ?: []) / 200));
    }

    public function getFormattedContentAttribute(): string
    {
        return HtmlSanitizer::clean((string) $this->content);
    }
}
