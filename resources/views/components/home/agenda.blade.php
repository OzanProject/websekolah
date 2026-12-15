@props(['agenda'])

@php
    $schoolName = $globalSchoolName ?? 'Sekolah';
    $upcomingAgendas = array_values(array_filter($agenda, fn ($item) => !($item['is_past'] ?? false)));
    $pastAgendas = array_values(array_filter($agenda, fn ($item) => ($item['is_past'] ?? false)));
    $orderedAgendas = array_merge($upcomingAgendas, $pastAgendas);
    $hasBothGroups = count($upcomingAgendas) > 0 && count($pastAgendas) > 0;
@endphp

<section id="agenda" class="py-20 lg:py-28 bg-[#FAFAFA]" data-testid="agenda-section">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-3 gap-10">
            <div class="lg:col-span-1">
                <div class="lg:sticky lg:top-32">
                    <div class="inline-block text-sm font-semibold text-[#1E3A8A] bg-[#EFF6FF] px-4 py-1.5 rounded-full mb-4">
                        Kalender Sekolah
                    </div>
                    <h2 class="text-3xl md:text-4xl lg:text-5xl font-bold text-[#0F172A] mb-5" data-testid="agenda-title">
                        Agenda Kegiatan
                    </h2>
                    <p class="text-slate-600 leading-relaxed mb-6">
                        Jadwal kegiatan, acara, dan kalender akademik {{ $schoolName }} yang akan datang.
                    </p>
                    @if(request()->is('/'))
                        <a href="{{ url('/agenda') }}" class="inline-flex items-center justify-center whitespace-nowrap text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 h-10 px-4 py-2 rounded-md bg-[#1E3A8A] hover:bg-[#1E40AF] text-white" data-testid="agenda-view-all-btn">
                            Lihat Semua Agenda <x-lucide-arrow-right class="w-4 h-4 ml-2" aria-hidden="true" />
                        </a>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-2 space-y-4">
                @forelse($orderedAgendas as $i => $a)
                    @php
                        $isPast = $a['is_past'] ?? false;
                        $isToday = $a['is_today'] ?? false;
                    @endphp

                    @if($hasBothGroups && $i === count($upcomingAgendas))
                        <div class="flex items-center gap-3 pt-4 pb-1" aria-label="Agenda yang sudah selesai">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Agenda Selesai</span>
                            <div class="flex-1 h-px bg-slate-200"></div>
                        </div>
                    @endif

                    <div class="group flex gap-5 p-5 lg:p-6 rounded-2xl border transition-all {{ $isPast ? 'bg-slate-50/80 border-slate-200/80 opacity-80 hover:opacity-100' : 'bg-white border-slate-200 hover:border-[#1E3A8A] hover:shadow-md' }}" data-testid="agenda-item-{{ $i }}">
                        <time datetime="{{ \Carbon\Carbon::parse($a['date'])->toDateString() }}" class="flex-shrink-0 w-20 lg:w-24 transition-colors rounded-xl flex flex-col items-center justify-center py-3 {{ $isPast ? 'bg-slate-200/70 text-slate-500' : 'bg-[#EFF6FF] group-hover:bg-[#1E3A8A]' }}">
                            <span class="text-3xl lg:text-4xl font-bold transition-colors {{ $isPast ? 'text-slate-500' : 'text-[#1E3A8A] group-hover:text-white' }}" style="font-family: 'Outfit', sans-serif;">
                                {{ $a['day'] }}
                            </span>
                            <span class="text-xs uppercase font-semibold tracking-wider transition-colors {{ $isPast ? 'text-slate-500' : 'text-[#1E3A8A] group-hover:text-[#F59E0B]' }}">
                                {{ $a['month'] }}
                            </span>
                        </time>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-lg font-bold mb-2 leading-snug transition-colors {{ $isPast ? 'text-slate-600' : 'text-[#0F172A] group-hover:text-[#1E3A8A]' }}">
                                {{ $a['title'] }}
                                @if($isToday)
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold tracking-wider uppercase bg-emerald-100 text-emerald-700">Hari Ini</span>
                                @elseif($isPast)
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold tracking-wider uppercase bg-slate-200 text-slate-600">Selesai</span>
                                @endif
                            </h3>
                            <div class="flex flex-wrap gap-x-5 gap-y-1.5 text-sm {{ $isPast ? 'text-slate-500' : 'text-slate-600' }}">
                                <span class="flex items-center gap-1.5"><x-lucide-clock class="w-4 h-4 {{ $isPast ? 'text-slate-400' : 'text-[#F59E0B]' }}" aria-hidden="true" /> {{ $a['time'] }}</span>
                                <span class="flex items-center gap-1.5"><x-lucide-map-pin class="w-4 h-4 {{ $isPast ? 'text-slate-400' : 'text-[#F59E0B]' }}" aria-hidden="true" /> {{ $a['location'] }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-slate-500">
                    Belum ada agenda kegiatan yang terjadwal.
                </div>
                @endforelse
            </div>
        </div>
    </div>
</section>
