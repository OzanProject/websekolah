@extends('layouts.app')

@php
    $publishedAt = \Carbon\Carbon::parse($news->date);
    $modifiedAt = $news->updated_at ?? $publishedAt;
    $shareUrl = route('news.show', $news->slug);
    $description = Str::limit($news->excerpt, 155);
    $imageUrl = $news->image_url;
    $publisherName = $globalSchoolName ?? config('app.name', 'Sekolah');
    $publisherLogo = (isset($schoolProfile) && $schoolProfile->school_logo)
        ? asset('storage/' . $schoolProfile->school_logo)
        : null;

    $articleSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'NewsArticle',
        'mainEntityOfPage' => [
            '@type' => 'WebPage',
            '@id' => $shareUrl,
        ],
        'headline' => $news->title,
        'description' => $description,
        'image' => [$imageUrl],
        'datePublished' => $publishedAt->toIso8601String(),
        'dateModified' => $modifiedAt->toIso8601String(),
        'articleSection' => $news->category?->name,
        'author' => [
            '@type' => 'Person',
            'name' => $news->author?->name ?? $publisherName,
        ],
        'publisher' => array_filter([
            '@type' => 'Organization',
            'name' => $publisherName,
            'logo' => $publisherLogo ? [
                '@type' => 'ImageObject',
                'url' => $publisherLogo,
            ] : null,
        ]),
    ]);

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => __('Beranda'),
                'item' => url('/'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => __('Berita'),
                'item' => route('news.index'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 3,
                'name' => $news->title,
                'item' => $shareUrl,
            ],
        ],
    ];

    $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
@endphp

@section('title', $news->title)
@section('og_type', 'article')
@section('og_title', $news->title)
@section('og_description', $description)
@section('og_image', $imageUrl)

@push('preload')
    <link rel="preload" as="image" href="{{ $imageUrl }}" fetchpriority="high">
@endpush

@push('meta')
    <meta property="article:published_time" content="{{ $publishedAt->toIso8601String() }}">
    <meta property="article:modified_time" content="{{ $modifiedAt->toIso8601String() }}">
    @if($news->category)
        <meta property="article:section" content="{{ $news->category->name }}">
    @endif
    @if($news->author)
        <meta property="article:author" content="{{ $news->author->name }}">
    @endif
    <script type="application/ld+json">{!! json_encode($articleSchema, $jsonFlags) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, $jsonFlags) !!}</script>
@endpush

@section('content')
<div class="pt-12 sm:pt-16 pb-20 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb Navigation -->
        <nav aria-label="Breadcrumb" class="mb-6">
            <ol class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
                <li>
                    <a href="{{ url('/') }}" class="hover:text-[#1E3A8A] transition-colors">{{ __('Beranda') }}</a>
                </li>
                <li aria-hidden="true" class="text-slate-300">/</li>
                <li>
                    <a href="{{ route('news.index') }}" class="hover:text-[#1E3A8A] transition-colors">{{ __('Berita') }}</a>
                </li>
                <li aria-hidden="true" class="text-slate-300">/</li>
                <li aria-current="page" class="text-slate-700 font-medium line-clamp-1 max-w-[220px] sm:max-w-md">
                    {{ $news->title }}
                </li>
            </ol>
        </nav>

        <article>
            <header class="mb-8">
                <a href="{{ route('news.index') }}" class="text-[#1E3A8A] text-sm font-medium inline-flex items-center gap-2 hover:text-[#F59E0B] transition-colors mb-5">
                    <x-lucide-arrow-left class="w-4 h-4" /> {{ __('Kembali ke Indeks Berita') }}
                </a>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[#0F172A] leading-tight mb-6">
                    {{ $news->title }}
                </h1>

                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-slate-500 border-y border-slate-100 py-4">
                    @if($news->category)
                    <div class="flex items-center gap-2">
                        <x-lucide-tag class="w-4 h-4 text-[#F59E0B]" aria-hidden="true" />
                        <span class="font-medium text-[#0F172A]">{{ $news->category->name }}</span>
                    </div>
                    @endif
                    <div class="flex items-center gap-2">
                        <x-lucide-calendar class="w-4 h-4" aria-hidden="true" />
                        <time datetime="{{ $publishedAt->toIso8601String() }}">{{ $publishedAt->translatedFormat('d F Y') }}</time>
                    </div>
                    @if($news->author)
                    <div class="flex items-center gap-2">
                        <x-lucide-user class="w-4 h-4" aria-hidden="true" />
                        <span>{{ __('Oleh') }}: {{ $news->author->name }}</span>
                    </div>
                    @endif
                    <div class="flex items-center gap-2">
                        <x-lucide-clock class="w-4 h-4" aria-hidden="true" />
                        <span>{{ $news->reading_time }} {{ __('Menit Baca') }}</span>
                    </div>
                </div>
            </header>

            <figure class="rounded-2xl overflow-hidden mb-10 border border-slate-100 shadow-sm bg-slate-100 aspect-[16/9]">
                <img
                    src="{{ $imageUrl }}"
                    alt="{{ $news->title }}"
                    class="w-full h-full object-cover"
                    loading="eager"
                    fetchpriority="high"
                    decoding="async"
                >
            </figure>

            <div class="prose prose-slate prose-lg max-w-none text-slate-700 leading-relaxed mb-12">
                {!! $news->formatted_content !!}
            </div>

            <!-- Share Buttons (Responsive: tampil konsisten di Mobile, Tablet & Desktop) -->
            <footer class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 py-6 border-y border-slate-100 mb-16" data-share-container data-share-url="{{ $shareUrl }}" data-share-title="{{ $news->title }}">
                <span class="text-sm font-semibold text-slate-700 uppercase tracking-wider">{{ __('Bagikan') }}:</span>
                <div class="flex flex-wrap items-center gap-2.5">
                    <button
                        type="button"
                        id="nativeShareBtn"
                        class="hidden w-10 h-10 rounded-full bg-[#1E3A8A] text-white items-center justify-center hover:bg-[#1E40AF] transition-all hover:scale-105"
                        aria-label="{{ __('Bagikan') }}"
                        title="{{ __('Bagikan') }}"
                    >
                        <x-lucide-share-2 class="w-5 h-5" />
                    </button>

                    <a
                        href="https://api.whatsapp.com/send?text={{ urlencode($news->title . ' ' . $shareUrl) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex w-10 h-10 rounded-full bg-[#25D366] text-white items-center justify-center hover:bg-[#1EBE5A] transition-all hover:scale-105"
                        aria-label="Bagikan ke WhatsApp"
                        title="Bagikan ke WhatsApp"
                    >
                        <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
                    </a>

                    <a
                        href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex w-10 h-10 rounded-full bg-[#1877F2] text-white items-center justify-center hover:bg-[#1560CA] transition-all hover:scale-105"
                        aria-label="Bagikan ke Facebook"
                        title="Bagikan ke Facebook"
                    >
                        <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.469h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.469h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    </a>

                    <a
                        href="https://twitter.com/intent/tweet?url={{ urlencode($shareUrl) }}&text={{ urlencode($news->title) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex w-10 h-10 rounded-full bg-black text-white items-center justify-center hover:bg-gray-800 transition-all hover:scale-105"
                        aria-label="Bagikan ke X"
                        title="Bagikan ke X"
                    >
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 22.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                    </a>

                    <button
                        type="button"
                        id="copyLinkBtn"
                        class="inline-flex w-10 h-10 rounded-full bg-slate-200 text-slate-600 items-center justify-center hover:bg-slate-300 transition-all hover:scale-105"
                        aria-label="{{ __('Salin Tautan') }}"
                        title="{{ __('Salin Tautan') }}"
                    >
                        <x-lucide-link class="w-5 h-5 transition-transform" id="copyIcon" />
                    </button>

                    <span id="copyToast" role="status" aria-live="polite" class="text-sm text-green-600 font-medium opacity-0 transition-opacity duration-300">
                        {{ __('Tautan berhasil disalin!') }}
                    </span>
                </div>
            </footer>
        </article>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const container = document.querySelector('[data-share-container]');
                if (!container) return;

                const shareUrl = container.dataset.shareUrl;
                const shareTitle = container.dataset.shareTitle;
                const nativeBtn = document.getElementById('nativeShareBtn');
                const copyBtn = document.getElementById('copyLinkBtn');
                const toast = document.getElementById('copyToast');

                if (nativeBtn && typeof navigator.share === 'function') {
                    nativeBtn.classList.remove('hidden');
                    nativeBtn.classList.add('inline-flex');
                    nativeBtn.addEventListener('click', function () {
                        navigator.share({ title: shareTitle, url: shareUrl }).catch(function () {});
                    });
                }

                function showCopyFeedback() {
                    if (!toast || !copyBtn) return;
                    toast.classList.remove('opacity-0');
                    copyBtn.classList.add('bg-green-100', 'text-green-600');
                    copyBtn.classList.remove('bg-slate-200', 'text-slate-600');
                    setTimeout(function () {
                        toast.classList.add('opacity-0');
                        copyBtn.classList.remove('bg-green-100', 'text-green-600');
                        copyBtn.classList.add('bg-slate-200', 'text-slate-600');
                    }, 2000);
                }

                function copyFallback(text) {
                    const textarea = document.createElement('textarea');
                    textarea.value = text;
                    textarea.setAttribute('readonly', '');
                    textarea.style.position = 'fixed';
                    textarea.style.opacity = '0';
                    document.body.appendChild(textarea);
                    textarea.select();
                    try {
                        document.execCommand('copy');
                        showCopyFeedback();
                    } finally {
                        document.body.removeChild(textarea);
                    }
                }

                if (copyBtn) {
                    copyBtn.addEventListener('click', function () {
                        if (navigator.clipboard && window.isSecureContext) {
                            navigator.clipboard.writeText(shareUrl)
                                .then(showCopyFeedback)
                                .catch(function () { copyFallback(shareUrl); });
                        } else {
                            copyFallback(shareUrl);
                        }
                    });
                }
            });
        </script>

        @if($relatedNews->count() > 0)
        <section aria-labelledby="related-news-heading" class="pt-10 border-t border-slate-200">
            <h2 id="related-news-heading" class="text-2xl font-bold text-[#0F172A] mb-8">{{ __('Berita Lainnya') }}</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($relatedNews as $related)
                <a href="{{ route('news.show', $related->slug) }}" class="group block">
                    <div class="bg-slate-50 rounded-xl overflow-hidden mb-4 border border-slate-100 aspect-video">
                        <img
                            src="{{ $related->image_url }}"
                            alt="{{ $related->title }}"
                            class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                            loading="lazy"
                            decoding="async"
                        >
                    </div>
                    <h3 class="font-bold text-[#0F172A] group-hover:text-[#1E3A8A] line-clamp-2 transition-colors mb-2">{{ $related->title }}</h3>
                    <div class="text-xs text-slate-500 flex items-center gap-1">
                        <x-lucide-calendar class="w-3.5 h-3.5" aria-hidden="true" />
                        <time datetime="{{ \Carbon\Carbon::parse($related->date)->toIso8601String() }}">{{ \Carbon\Carbon::parse($related->date)->translatedFormat('d M Y') }}</time>
                    </div>
                </a>
                @endforeach
            </div>
        </section>
        @endif
    </div>
</div>
@endsection
