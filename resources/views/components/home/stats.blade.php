@props(['profile'])

@php
    $schoolName = $profile?->school_name ?: ($globalSchoolName ?? 'Sekolah');
    $stats = [
        ['testid' => 'stat-jumlah-siswa', 'target' => (int) ($profile?->stat_student ?? 0), 'suffix' => '+', 'label' => 'Jumlah Siswa', 'icon' => 'lucide-users'],
        ['testid' => 'stat-guru-staf', 'target' => (int) ($profile?->stat_teacher ?? 0), 'suffix' => '', 'label' => 'Guru & Staf', 'icon' => 'lucide-graduation-cap'],
        ['testid' => 'stat-rombongan-belajar', 'target' => (int) ($profile?->stat_class ?? 0), 'suffix' => '', 'label' => 'Rombongan Belajar', 'icon' => 'lucide-book-open'],
        ['testid' => 'stat-prestasi-diraih', 'target' => (int) ($profile?->stat_achievement ?? 0), 'suffix' => '+', 'label' => 'Prestasi Diraih', 'icon' => 'lucide-award'],
    ];
@endphp

<section class="relative py-20 lg:py-28 bg-[#1E3A8A] overflow-hidden" data-testid="stats-section" x-data="{ shown: false }" x-init="$nextTick(() => { const obs = new IntersectionObserver(e => { if (e[0].isIntersecting) { shown = true; obs.disconnect(); } }, { threshold: 0.25 }); obs.observe($el); })">
    <!-- Decorative -->
    <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 32px 32px;"></div>
    <div class="absolute top-0 right-0 w-96 h-96 bg-[#F59E0B]/10 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2"></div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-14">
            <div class="inline-block text-sm font-semibold text-[#F59E0B] bg-white/10 px-4 py-1.5 rounded-full mb-4">
                Mengapa Memilih Kami
            </div>
            <h2 class="text-3xl md:text-4xl lg:text-5xl font-bold text-white mb-4" data-testid="stats-title">
                Pencapaian Sekolah Kami
            </h2>
            <p class="text-white/75 leading-relaxed">
                Angka-angka yang menunjukkan dedikasi dan kualitas pendidikan di {{ $schoolName }}
            </p>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-12">
            @foreach($stats as $stat)
            <div class="text-center" data-testid="{{ $stat['testid'] }}" x-data="statCounter({{ $stat['target'] }})" x-init="$watch('shown', val => { if (val) start(); })">
                <div class="inline-flex w-16 h-16 rounded-2xl bg-white/10 backdrop-blur items-center justify-center mb-5">
                    <x-dynamic-component :component="$stat['icon']" class="w-8 h-8 text-[#F59E0B]" stroke-width="2" aria-hidden="true" />
                </div>
                <div class="text-5xl lg:text-6xl font-bold text-white mb-2" style="font-family: 'Outfit', sans-serif;">
                    <span x-text="display">{{ $stat['target'] }}</span>{{ $stat['suffix'] }}
                </div>
                <div class="text-white/80 font-medium">{{ $stat['label'] }}</div>
            </div>
            @endforeach
        </div>
    </div>
</section>

<script>
    function statCounter(target) {
        return {
            target: Number(target) || 0,
            display: Number(target) || 0,
            started: false,
            start() {
                if (this.started || this.target <= 0) return;
                this.started = true;
                const duration = 1200;
                const startTime = performance.now();
                const step = (now) => {
                    const progress = Math.min((now - startTime) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    this.display = Math.round(this.target * eased);
                    if (progress < 1) {
                        requestAnimationFrame(step);
                    } else {
                        this.display = this.target;
                    }
                };
                this.display = 0;
                requestAnimationFrame(step);
            }
        };
    }
</script>
