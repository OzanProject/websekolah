@extends('layouts.app')

@php
    $schoolName = $globalSchoolName ?? config('app.name', 'Sekolah');
    $meta = $download->badge_meta;
    $docUrl = route('downloads.show', $download->slug);
    $docDesc = $download->description
        ?: "Unduh dokumen resmi {$download->title} ({$download->file_type_group}, {$download->formatted_size}) kategori {$download->category} dari {$schoolName}.";

    $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
    $documentSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'DigitalDocument',
        'name' => $download->title,
        'description' => \Illuminate\Support\Str::limit(strip_tags($docDesc), 300),
        'url' => $docUrl,
        'encodingFormat' => $download->mime_type,
        'contentSize' => $download->formatted_size,
        'datePublished' => $download->created_at->toAtomString(),
        'dateModified' => $download->updated_at->toAtomString(),
        'publisher' => [
            '@type' => 'School',
            'name' => $schoolName,
            'url' => url('/'),
        ],
    ];
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Unduhan', 'item' => route('downloads.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $download->title, 'item' => $docUrl],
        ],
    ];
@endphp

@section('title', $download->title . ' - Unduhan')
@section('og_title', $download->title)
@section('og_description', \Illuminate\Support\Str::limit(strip_tags($docDesc), 160))

@push('meta')
    <script type="application/ld+json">{!! json_encode($documentSchema, $jsonFlags) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, $jsonFlags) !!}</script>
@endpush

@section('content')
<div class="pt-10 sm:pt-14 pb-20 bg-[#FAFAFA] min-h-screen">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="mb-6">
            <ol class="flex flex-wrap items-center gap-2 text-xs sm:text-sm text-slate-500">
                <li><a href="{{ url('/') }}" class="hover:text-[#1E3A8A] transition-colors">Beranda</a></li>
                <li aria-hidden="true" class="text-slate-300">/</li>
                <li><a href="{{ route('downloads.index') }}" class="hover:text-[#1E3A8A] transition-colors">Pusat Unduhan</a></li>
                <li aria-hidden="true" class="text-slate-300">/</li>
                <li aria-current="page" class="text-slate-700 font-medium line-clamp-1 max-w-[220px] sm:max-w-md">{{ $download->title }}</li>
            </ol>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Main Document Detail Card --}}
            <article class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-6 sm:p-8">
                    <div class="flex items-start gap-4 mb-5">
                        <div class="w-14 h-14 rounded-2xl {{ $meta['tw_icon_bg'] }} border {{ $meta['tw_bg'] }} flex flex-col items-center justify-center shrink-0">
                            <x-lucide-file-text class="w-5 h-5 mb-0.5" aria-hidden="true" />
                            <span class="text-[10px] font-extrabold tracking-wider leading-none">{{ $meta['label'] }}</span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <a href="{{ route('downloads.index', ['kategori' => $download->category]) }}"
                                   class="px-3 py-0.5 rounded-full text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                                    {{ $download->category }}
                                </a>
                                <span class="text-xs text-slate-400">&bull;</span>
                                <span class="text-xs font-medium text-slate-500">{{ $download->file_type_group }}</span>
                            </div>
                            <h1 class="text-xl sm:text-2xl font-bold text-[#0F172A] leading-snug">
                                {{ $download->title }}
                            </h1>
                        </div>
                    </div>

                    <p class="text-slate-600 text-sm sm:text-base leading-relaxed mb-6">
                        {{ $docDesc }}
                    </p>

                    {{-- Metadata Grid --}}
                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200/80 mb-6 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500 mb-1">Format</dt>
                            <dd class="font-bold text-slate-800 uppercase">{{ $download->file_extension }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 mb-1">Ukuran</dt>
                            <dd class="font-bold text-slate-800">{{ $download->formatted_size }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 mb-1">Diperbarui</dt>
                            <dd class="font-bold text-slate-800">{{ $download->updated_at->translatedFormat('d M Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 mb-1">Diunduh</dt>
                            <dd class="font-bold text-slate-800">{{ number_format($download->download_count, 0, ',', '.') }} kali</dd>
                        </div>
                    </dl>

                    {{-- Primary Download CTA + Share --}}
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3"
                         x-data="{
                             copied: false,
                             copyLink() {
                                 const url = '{{ $docUrl }}';
                                 if (navigator.clipboard && window.isSecureContext) {
                                     navigator.clipboard.writeText(url).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2500); });
                                 } else {
                                     const ta = document.createElement('textarea');
                                     ta.value = url;
                                     ta.style.position = 'fixed';
                                     ta.style.opacity = '0';
                                     document.body.appendChild(ta);
                                     ta.select();
                                     try { document.execCommand('copy'); this.copied = true; setTimeout(() => this.copied = false, 2500); } catch (e) {}
                                     document.body.removeChild(ta);
                                 }
                             }
                         }">
                        <a href="{{ route('downloads.file', $download->slug) }}"
                           rel="nofollow"
                           class="flex-1 inline-flex items-center justify-center gap-2 bg-[#1E3A8A] hover:bg-blue-800 text-white font-bold py-3.5 px-6 rounded-xl transition shadow-xs text-sm sm:text-base">
                            <x-lucide-download class="w-5 h-5 shrink-0" aria-hidden="true" />
                            <span>Unduh Dokumen ({{ $download->formatted_size }})</span>
                        </a>

                        <div class="flex items-center gap-2">
                            <a href="https://wa.me/?text={{ urlencode($download->title . ' - ' . $docUrl) }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 py-3.5 px-4 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-semibold text-sm transition"
                               aria-label="Bagikan ke WhatsApp">
                                <x-lucide-share-2 class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span>WhatsApp</span>
                            </a>
                            <button type="button"
                                    @click="copyLink()"
                                    class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 py-3.5 px-4 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-sm transition cursor-pointer">
                                <x-lucide-check x-show="copied" class="w-4 h-4 text-emerald-600 shrink-0" aria-hidden="true" x-cloak />
                                <x-lucide-copy x-show="!copied" class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span x-text="copied ? 'Tersalin!' : 'Salin Link'">Salin Link</span>
                            </button>
                        </div>
                    </div>

                    {{-- Security Notice --}}
                    <div class="mt-6 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-900 text-xs flex items-start gap-2.5 leading-relaxed">
                        <x-lucide-shield-check class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" aria-hidden="true" />
                        <span>Dokumen ini diunggah oleh operator resmi <strong>{{ $schoolName }}</strong> dan didistribusikan melalui jalur unduhan aman terverifikasi.</span>
                    </div>
                </div>
            </article>

            {{-- Sidebar: Related Downloads --}}
            <aside class="lg:col-span-4 space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6">
                    <h2 class="text-base font-bold text-[#0F172A] mb-4 flex items-center gap-2">
                        <x-lucide-folder-down class="w-4 h-4 text-[#1E3A8A]" aria-hidden="true" />
                        <span>Dokumen Terkait</span>
                    </h2>

                    @if($relatedDownloads->isNotEmpty())
                        <div class="space-y-3">
                            @foreach($relatedDownloads as $rel)
                                @php $relMeta = $rel->badge_meta; @endphp
                                <a href="{{ route('downloads.show', $rel->slug) }}"
                                   class="block p-3.5 rounded-xl border border-slate-100 hover:border-blue-200 hover:bg-blue-50/40 transition">
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $relMeta['tw_bg'] }}">
                                            {{ $relMeta['label'] }}
                                        </span>
                                        <span class="text-[11px] text-slate-400">{{ $rel->formatted_size }}</span>
                                    </div>
                                    <div class="text-sm font-semibold text-slate-800 line-clamp-2 leading-snug">
                                        {{ $rel->title }}
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-500">Belum ada dokumen lainnya.</p>
                    @endif

                    <a href="{{ route('downloads.index') }}"
                       class="mt-5 w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition">
                        <x-lucide-arrow-left class="w-3.5 h-3.5" aria-hidden="true" />
                        <span>Lihat Semua Dokumen</span>
                    </a>
                </div>
            </aside>
        </div>
    </div>
</div>
@endsection
