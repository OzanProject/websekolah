@props(['latestNews'])

<!-- Berita Preview Section -->
<section id="news" class="py-20 bg-[#FAFAFA]" data-testid="news-section">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap justify-between items-end gap-4 mb-12">
            <div>
                <h2 class="text-3xl font-bold text-[#0F172A]">{{ __('Berita Terbaru') }}</h2>
                <div class="w-20 h-1 bg-[#F59E0B] mt-4 rounded-full"></div>
            </div>
            <a href="{{ route('news.index') }}" class="text-[#1E3A8A] font-medium hover:underline inline-flex items-center gap-1">
                Lihat Semua <x-lucide-arrow-right class="w-4 h-4" aria-hidden="true" />
            </a>
        </div>

        <div class="grid md:grid-cols-3 gap-8">
            @forelse($latestNews as $news)
            <article class="bg-white rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition border border-slate-100 flex flex-col h-full group">
                <div class="aspect-video overflow-hidden relative bg-slate-100">
                    <img
                        loading="lazy"
                        decoding="async"
                        src="{{ $news->image_url }}"
                        alt="{{ $news->title }}"
                        class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                    >
                    @if($news->category)
                    <div class="absolute top-4 left-4 bg-[#F59E0B] text-[#0F172A] text-xs font-bold px-3 py-1 rounded-full shadow-sm">
                        {{ $news->category->name }}
                    </div>
                    @endif
                </div>
                <div class="p-6 flex flex-col flex-1">
                    <div class="flex items-center gap-4 text-xs text-slate-500 mb-3">
                        <span class="flex items-center gap-1">
                            <x-lucide-calendar class="w-3.5 h-3.5" aria-hidden="true" />
                            <time datetime="{{ \Carbon\Carbon::parse($news->date)->toIso8601String() }}">
                                {{ \Carbon\Carbon::parse($news->date)->translatedFormat('d M Y') }}
                            </time>
                        </span>
                    </div>
                    <h3 class="text-lg font-bold text-[#0F172A] mb-3 line-clamp-2">
                        <a href="{{ route('news.show', $news->slug) }}" class="hover:text-[#1E3A8A]">{{ $news->title }}</a>
                    </h3>
                    <p class="text-slate-600 text-sm line-clamp-3 mb-4">{{ Str::limit($news->excerpt, 100) }}</p>
                    <div class="mt-auto pt-4 border-t border-slate-100">
                        <a href="{{ route('news.show', $news->slug) }}" class="text-[#1E3A8A] text-sm font-semibold inline-flex items-center gap-1 hover:text-[#F59E0B] transition">
                            {{ __('Baca Selengkapnya') }} <x-lucide-arrow-right class="w-4 h-4" aria-hidden="true" />
                        </a>
                    </div>
                </div>
            </article>
            @empty
            <div class="col-span-full text-center py-12 text-slate-500">
                {{ __('Belum ada berita yang diterbitkan.') }}
            </div>
            @endforelse
        </div>
    </div>
</section>
