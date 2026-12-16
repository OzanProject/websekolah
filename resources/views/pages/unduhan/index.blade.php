@extends('layouts.app')

@php
    $schoolName = $globalSchoolName ?? config('app.name', 'Sekolah');
    $pageTitle = 'Pusat Unduhan & Dokumen';
    if ($category !== '') {
        $pageTitle = "Unduhan Kategori {$category}";
    }
    $pageDesc = "Unduh dokumen resmi {$schoolName} dalam format PDF, Word, Excel, dan PowerPoint: formulir, surat edaran, jadwal, kurikulum, dan modul belajar.";

    $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
    $collectionSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $pageTitle . ' - ' . $schoolName,
        'description' => $pageDesc,
        'url' => route('downloads.index'),
        'mainEntity' => [
            '@type' => 'ItemList',
            'numberOfItems' => $downloads->total(),
            'itemListElement' => $downloads->values()->map(fn ($item, $idx) => [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'url' => route('downloads.show', $item->slug),
                'name' => $item->title,
            ])->all(),
        ],
    ];
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Unduhan', 'item' => route('downloads.index')],
        ],
    ];

    $typeFilters = [
        '' => 'Semua Format',
        'pdf' => 'PDF',
        'word' => 'Word',
        'excel' => 'Excel',
        'ppt' => 'PowerPoint',
        'lainnya' => 'Lainnya',
    ];
@endphp

@section('title', $pageTitle)
@section('og_title', $pageTitle . ' | ' . $schoolName)
@section('og_description', \Illuminate\Support\Str::limit($pageDesc, 160))

@push('meta')
    <script type="application/ld+json">{!! json_encode($collectionSchema, $jsonFlags) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, $jsonFlags) !!}</script>
@endpush

@section('content')
<div class="bg-[#FAFAFA] min-h-screen">
    {{-- Flush Hero Banner (langsung menempel rapi di bawah sticky navbar) --}}
    <section class="relative bg-gradient-to-br from-[#0F172A] via-[#1E3A8A] to-[#1D4ED8] text-white overflow-hidden">
        <div class="absolute inset-0 opacity-10 pointer-events-none" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 36px 36px;"></div>

        <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
            <nav aria-label="Breadcrumb" class="mb-5">
                <ol class="flex items-center gap-2 text-xs sm:text-sm text-blue-200">
                    <li><a href="{{ url('/') }}" class="hover:text-white transition-colors">Beranda</a></li>
                    <li aria-hidden="true" class="text-blue-300/60">/</li>
                    <li aria-current="page" class="text-white font-medium">Pusat Unduhan</li>
                </ol>
            </nav>

            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/10 border border-white/15 text-[#F59E0B] mb-4">
                        <x-lucide-shield-check class="w-3.5 h-3.5" aria-hidden="true" />
                        <span>Dokumen Resmi &amp; Terverifikasi</span>
                    </span>
                    <h1 class="text-2xl sm:text-4xl font-bold tracking-tight text-white mb-3">{{ $pageTitle }}</h1>
                    <p class="text-blue-100/90 text-sm sm:text-base leading-relaxed">
                        Unduh berkas resmi sekolah seperti surat edaran, formulir, jadwal pelajaran, kurikulum, dan modul dalam format PDF, Word, Excel, maupun PowerPoint.
                    </p>
                </div>

                <div class="inline-flex items-center gap-3.5 bg-white/10 backdrop-blur-sm border border-white/15 rounded-2xl px-5 py-4 self-start md:self-center shrink-0">
                    <div class="w-11 h-11 rounded-xl bg-[#F59E0B] text-[#0F172A] flex items-center justify-center shrink-0">
                        <x-lucide-folder-down class="w-5 h-5" aria-hidden="true" />
                    </div>
                    <div>
                        <div class="text-2xl font-bold leading-none text-white">{{ number_format($totalDocuments, 0, ',', '.') }}</div>
                        <div class="text-xs text-blue-100 mt-1">Dokumen Tersedia</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Main Content --}}
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        {{-- Search & Filter Panel --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 sm:p-5 mb-8">
            <form action="{{ route('downloads.index') }}" method="GET" class="space-y-4">
                <div class="flex flex-col md:flex-row gap-3">
                    <div class="relative flex-1">
                        <label for="search_download" class="sr-only">Cari dokumen</label>
                        <x-lucide-search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                        <input type="text"
                               id="search_download"
                               name="q"
                               value="{{ $search }}"
                               placeholder="Cari judul dokumen, surat edaran, formulir, modul..."
                               class="w-full h-11 pl-10 pr-4 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#1E3A8A] focus:border-transparent">
                    </div>

                    <div class="md:w-52 shrink-0">
                        <label for="filter_kategori" class="sr-only">Filter Kategori</label>
                        <select id="filter_kategori" name="kategori" class="w-full h-11 px-3.5 rounded-xl border border-slate-300 text-sm text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-[#1E3A8A] focus:border-transparent">
                            <option value="">Semua Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex gap-2 shrink-0">
                        <input type="hidden" name="tipe" value="{{ $type }}">
                        <button type="submit" class="h-11 px-5 inline-flex items-center justify-center gap-2 bg-[#1E3A8A] hover:bg-blue-800 text-white font-semibold text-sm rounded-xl transition cursor-pointer">
                            <x-lucide-search class="w-4 h-4" aria-hidden="true" />
                            <span>Cari</span>
                        </button>
                        @if($search !== '' || $category !== '' || $type !== '')
                            <a href="{{ route('downloads.index') }}" class="h-11 px-4 inline-flex items-center justify-center rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-100 text-sm font-medium transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Format Filter Pills --}}
                <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                    <span class="text-xs font-semibold text-slate-500 mr-1">Format File:</span>
                    @foreach($typeFilters as $key => $label)
                        @php
                            $pillParams = array_filter([
                                'q' => $search !== '' ? $search : null,
                                'kategori' => $category !== '' ? $category : null,
                                'tipe' => $key !== '' ? $key : null,
                            ]);
                            $isCurrent = $type === $key;
                        @endphp
                        <a href="{{ route('downloads.index', $pillParams) }}"
                           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold border transition {{ $isCurrent ? 'bg-[#1E3A8A] text-white border-[#1E3A8A] shadow-xs' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 hover:text-slate-900' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </form>
        </div>

        {{-- Result Summary --}}
        @if($downloads->isNotEmpty())
            <div class="flex items-center justify-between mb-4 px-1 text-xs sm:text-sm text-slate-500">
                <span>
                    Menampilkan <strong class="text-slate-800">{{ $downloads->firstItem() }}–{{ $downloads->lastItem() }}</strong>
                    dari <strong class="text-slate-800">{{ $downloads->total() }}</strong> dokumen
                </span>
                @if($search !== '' || $category !== '' || $type !== '')
                    <a href="{{ route('downloads.index') }}" class="text-[#1E3A8A] hover:underline font-medium">Hapus filter</a>
                @endif
            </div>

            {{-- Clean Horizontal Document Cards --}}
            <div class="space-y-4">
                @foreach($downloads as $doc)
                    @php $meta = $doc->badge_meta; @endphp
                    <article class="bg-white rounded-2xl border border-slate-200/80 shadow-xs hover:shadow-md hover:border-blue-200 transition-all p-5 sm:p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5">
                            {{-- File Type Tile --}}
                            <div class="flex items-center gap-3.5 sm:block shrink-0">
                                <div class="w-14 h-14 rounded-2xl {{ $meta['tw_icon_bg'] }} flex flex-col items-center justify-center border {{ $meta['tw_bg'] }}">
                                    <x-lucide-file-text class="w-5 h-5 mb-0.5" aria-hidden="true" />
                                    <span class="text-[10px] font-extrabold tracking-wider leading-none">{{ $meta['label'] }}</span>
                                </div>
                                <span class="sm:hidden inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                    {{ $doc->category }}
                                </span>
                            </div>

                            {{-- Document Info --}}
                            <div class="flex-1 min-w-0">
                                <div class="hidden sm:flex items-center gap-2 mb-1.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">
                                        {{ $doc->category }}
                                    </span>
                                    <span class="text-xs text-slate-400">&bull;</span>
                                    <span class="text-xs text-slate-500">{{ $doc->file_type_group }}</span>
                                </div>

                                <h2 class="text-base sm:text-lg font-bold text-[#0F172A] leading-snug mb-1.5">
                                    <a href="{{ route('downloads.show', $doc->slug) }}" class="hover:text-[#1E3A8A] transition-colors">
                                        {{ $doc->title }}
                                    </a>
                                </h2>

                                @if($doc->description)
                                    <p class="text-sm text-slate-600 line-clamp-2 leading-relaxed mb-3">
                                        {{ $doc->description }}
                                    </p>
                                @endif

                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-500">
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-lucide-hard-drive class="w-3.5 h-3.5 text-slate-400" aria-hidden="true" />
                                        <span>{{ $doc->formatted_size }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-lucide-calendar class="w-3.5 h-3.5 text-slate-400" aria-hidden="true" />
                                        <span>{{ $doc->updated_at->translatedFormat('d M Y') }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-lucide-download class="w-3.5 h-3.5 text-slate-400" aria-hidden="true" />
                                        <span>{{ number_format($doc->download_count, 0, ',', '.') }} kali diunduh</span>
                                    </span>
                                </div>
                            </div>

                            {{-- Actions --}}
                            <div class="flex sm:flex-col items-stretch gap-2 pt-3 sm:pt-0 border-t sm:border-t-0 border-slate-100 sm:w-36 shrink-0">
                                <a href="{{ route('downloads.file', $doc->slug) }}"
                                   rel="nofollow"
                                   class="flex-1 inline-flex items-center justify-center gap-1.5 py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold bg-[#1E3A8A] hover:bg-blue-800 text-white transition shadow-xs">
                                    <x-lucide-download class="w-4 h-4 shrink-0" aria-hidden="true" />
                                    <span>Unduh</span>
                                </a>
                                <a href="{{ route('downloads.show', $doc->slug) }}"
                                   class="flex-1 inline-flex items-center justify-center gap-1.5 py-2.5 px-4 rounded-xl text-xs sm:text-sm font-semibold border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 transition">
                                    <x-lucide-eye class="w-4 h-4 shrink-0" aria-hidden="true" />
                                    <span>Detail</span>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-10 flex justify-center">
                {{ $downloads->links() }}
            </div>
        @else
            <div class="bg-white rounded-2xl border border-dashed border-slate-300 py-14 px-6 text-center">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                    <x-lucide-folder-open class="w-8 h-8" aria-hidden="true" />
                </div>
                <h2 class="text-lg font-bold text-slate-800 mb-1.5">Dokumen Tidak Ditemukan</h2>
                <p class="text-sm text-slate-500 max-w-md mx-auto leading-relaxed">
                    @if($search !== '' || $category !== '' || $type !== '')
                        Tidak ada dokumen yang cocok dengan pencarian atau filter yang dipilih.
                    @else
                        Belum ada dokumen yang dipublikasikan oleh pihak sekolah saat ini.
                    @endif
                </p>
                @if($search !== '' || $category !== '' || $type !== '')
                    <a href="{{ route('downloads.index') }}" class="mt-5 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#1E3A8A] text-white text-sm font-semibold hover:bg-blue-800 transition">
                        Tampilkan Semua Dokumen
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
