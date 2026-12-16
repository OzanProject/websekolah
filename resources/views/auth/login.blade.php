@php
    $profile = $schoolProfile ?? (\Illuminate\Support\Facades\Schema::hasTable('school_profiles') ? \App\Models\SchoolProfile::first() : null);
    $schoolName = $profile?->school_name ?: config('app.name', 'SMPN 4 Kadupandak');
    $schoolTagline = $profile?->school_tagline ?: 'Berkarakter, Berprestasi, Berakhlak Mulia';
    $logoUrl = null;
    if (!empty($profile?->school_logo)) {
        $logoUrl = filter_var($profile->school_logo, FILTER_VALIDATE_URL)
            ? $profile->school_logo
            : asset('storage/' . ltrim($profile->school_logo, '/'));
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk Panel Admin | {{ $schoolName }}</title>

    @if($logoUrl)
        <link rel="icon" href="{{ $logoUrl }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased bg-slate-50 text-[#0F172A] font-sans min-h-screen">
    <div class="min-h-screen flex flex-col lg:flex-row">

        {{-- Left Panel: School Brand Showcase (Desktop) --}}
        <aside class="hidden lg:flex lg:w-5/12 xl:w-1/2 relative bg-gradient-to-br from-[#0F172A] via-[#1E3A8A] to-[#1D4ED8] text-white p-10 xl:p-14 flex-col justify-between overflow-hidden">
            {{-- Subtle dot pattern & ambient glow --}}
            <div class="absolute inset-0 opacity-10 pointer-events-none" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 32px 32px;"></div>
            <div class="absolute -bottom-32 -right-32 w-96 h-96 rounded-full bg-[#F59E0B]/20 blur-3xl pointer-events-none"></div>
            <div class="absolute -top-24 -left-24 w-80 h-80 rounded-full bg-blue-400/15 blur-3xl pointer-events-none"></div>

            {{-- Brand Top --}}
            <div class="relative z-10 flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-white p-1.5 shadow-lg flex items-center justify-center shrink-0 overflow-hidden">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Logo {{ $schoolName }}" class="w-full h-full object-contain">
                    @else
                        <x-lucide-graduation-cap class="w-7 h-7 text-[#1E3A8A]" aria-hidden="true" />
                    @endif
                </div>
                <div class="min-w-0">
                    <div class="font-bold text-lg leading-tight text-white truncate">{{ $schoolName }}</div>
                    <div class="text-xs text-blue-200 truncate mt-0.5">{{ $schoolTagline }}</div>
                </div>
            </div>

            {{-- Center Headline & Highlights --}}
            <div class="relative z-10 my-auto py-6 max-w-md">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/10 border border-white/15 text-[#F59E0B] mb-4">
                    <x-lucide-shield-check class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Sistem Manajemen Website Sekolah</span>
                </span>
                <h2 class="text-3xl xl:text-4xl font-bold leading-tight text-white mb-3">
                    Kelola Informasi &amp; Layanan Sekolah dalam Satu Panel.
                </h2>
                <p class="text-blue-100 text-sm xl:text-base leading-relaxed mb-6">
                    Publikasikan berita, agenda, galeri, pusat unduhan dokumen, serta verifikasi pendaftaran PPDB secara cepat dan terstruktur.
                </p>

                <div class="flex flex-col gap-3">
                    <div class="flex items-center gap-3 p-3.5 rounded-xl bg-white/10 backdrop-blur-sm border border-white/15">
                        <div class="w-9 h-9 rounded-lg bg-[#F59E0B]/20 text-[#F59E0B] flex items-center justify-center shrink-0">
                            <x-lucide-newspaper class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="text-xs sm:text-sm">
                            <div class="font-semibold text-white">Publikasi Konten &amp; Dokumen</div>
                            <div class="text-blue-200 text-xs">Berita, agenda, galeri foto, dan unduhan aman</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-3.5 rounded-xl bg-white/10 backdrop-blur-sm border border-white/15">
                        <div class="w-9 h-9 rounded-lg bg-emerald-400/20 text-emerald-300 flex items-center justify-center shrink-0">
                            <x-lucide-users class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="text-xs sm:text-sm">
                            <div class="font-semibold text-white">Manajemen PPDB Online</div>
                            <div class="text-blue-200 text-xs">Pantau pendaftar, verifikasi berkas &amp; pengumuman</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="relative z-10 text-xs text-blue-200">
                &copy; {{ date('Y') }} {{ $schoolName }}. Semua hak dilindungi.
            </div>
        </aside>

        {{-- Right Panel: Login Form --}}
        <main class="flex-1 flex flex-col justify-between p-6 sm:p-10 lg:p-12 bg-slate-50">
            {{-- Top Back Link --}}
            <div class="flex items-center justify-between max-w-md w-full mx-auto">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-slate-600 hover:text-[#1E3A8A] transition-colors">
                    <x-lucide-arrow-left class="w-4 h-4" aria-hidden="true" />
                    <span>Kembali ke Beranda</span>
                </a>
                @if($profile?->school_npsn)
                    <span class="text-xs text-slate-400 font-medium">NPSN: {{ $profile->school_npsn }}</span>
                @endif
            </div>

            {{-- Form Wrapper --}}
            <div class="w-full max-w-md mx-auto my-6">
                {{-- Mobile Brand Header --}}
                <div class="flex lg:hidden items-center gap-3 mb-6">
                    <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 p-1.5 shadow-sm flex items-center justify-center shrink-0">
                        @if($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Logo {{ $schoolName }}" class="w-full h-full object-contain">
                        @else
                            <x-lucide-graduation-cap class="w-6 h-6 text-[#1E3A8A]" aria-hidden="true" />
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="font-bold text-base text-[#0F172A] leading-tight truncate">{{ $schoolName }}</div>
                        <div class="text-xs text-slate-500 truncate">Panel Administrasi</div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-lg p-6 sm:p-8">
                    <div class="mb-6">
                        <h1 class="text-2xl font-bold text-[#0F172A] mb-1.5">Masuk Panel Admin</h1>
                        <p class="text-sm text-slate-500 leading-relaxed">Masukkan email dan kata sandi akun Anda untuk melanjutkan.</p>
                    </div>

                    {{-- Session Success Alert --}}
                    @if(session('success'))
                        <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-start gap-2.5" role="status">
                            <x-lucide-check-circle class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" aria-hidden="true" />
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    {{-- Session Error Alert --}}
                    @if(session('error'))
                        <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm flex items-start gap-2.5" role="alert">
                            <x-lucide-alert-triangle class="w-4 h-4 text-red-600 shrink-0 mt-0.5" aria-hidden="true" />
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    <form action="{{ route('login') }}"
                          method="POST"
                          class="flex flex-col gap-5"
                          x-data="{ showPassword: false, submitting: false }"
                          @submit="submitting = true">
                        @csrf

                        {{-- Email --}}
                        <div class="flex flex-col gap-1.5">
                            <label for="email" class="block text-sm font-semibold text-slate-700">Alamat Email</label>
                            <div class="relative w-full">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none flex items-center">
                                    <x-lucide-mail class="w-4 h-4" aria-hidden="true" />
                                </span>
                                <input type="email"
                                       id="email"
                                       name="email"
                                       value="{{ old('email') }}"
                                       autocomplete="email"
                                       autofocus
                                       required
                                       placeholder="admin@sekolah.sch.id"
                                       class="w-full h-11 pl-10 pr-4 rounded-xl border {{ $errors->has('email') ? 'border-red-400 focus:ring-red-500' : 'border-slate-300 focus:ring-[#1E3A8A]' }} bg-white text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:border-transparent transition">
                            </div>
                            @error('email')
                                <p class="text-xs text-red-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Password --}}
                        <div class="flex flex-col gap-1.5">
                            <div class="flex items-center justify-between">
                                <label for="password" class="block text-sm font-semibold text-slate-700">Kata Sandi</label>
                                @if(Route::has('password.request'))
                                    <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#1E3A8A] hover:text-blue-700 hover:underline">
                                        Lupa kata sandi?
                                    </a>
                                @endif
                            </div>
                            <div class="relative w-full">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none flex items-center">
                                    <x-lucide-lock class="w-4 h-4" aria-hidden="true" />
                                </span>
                                <input :type="showPassword ? 'text' : 'password'"
                                       id="password"
                                       name="password"
                                       autocomplete="current-password"
                                       required
                                       placeholder="Masukkan kata sandi"
                                       class="w-full h-11 pl-10 pr-11 rounded-xl border {{ $errors->has('password') ? 'border-red-400 focus:ring-red-500' : 'border-slate-300 focus:ring-[#1E3A8A]' }} bg-white text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:border-transparent transition">
                                <button type="button"
                                        @click="showPassword = !showPassword"
                                        :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer flex items-center justify-center">
                                    <x-lucide-eye x-show="!showPassword" class="w-4 h-4" aria-hidden="true" />
                                    <x-lucide-eye-off x-show="showPassword" class="w-4 h-4" aria-hidden="true" x-cloak />
                                </button>
                            </div>
                            @error('password')
                                <p class="text-xs text-red-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Remember Me --}}
                        <div class="flex items-center">
                            <label for="remember" class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                <input type="checkbox"
                                       id="remember"
                                       name="remember"
                                       {{ old('remember') ? 'checked' : '' }}
                                       class="w-4 h-4 rounded border-slate-300 text-[#1E3A8A] focus:ring-[#1E3A8A]">
                                <span class="text-sm text-slate-600">Ingat saya di perangkat ini</span>
                            </label>
                        </div>

                        {{-- Submit --}}
                        <button type="submit"
                                :disabled="submitting"
                                :class="submitting ? 'opacity-75 cursor-not-allowed' : ''"
                                class="w-full h-11 inline-flex items-center justify-center gap-2 rounded-xl bg-[#1E3A8A] hover:bg-blue-800 text-white font-bold text-sm shadow-sm transition cursor-pointer">
                            <x-lucide-log-in class="w-4 h-4" aria-hidden="true" />
                            <span x-text="submitting ? 'Memproses...' : 'Masuk ke Dashboard'">Masuk ke Dashboard</span>
                        </button>
                    </form>

                    @if(Route::has('register'))
                        <div class="mt-6 pt-5 border-t border-slate-100 text-center text-sm text-slate-500">
                            Belum memiliki akun?
                            <a href="{{ route('register') }}" class="font-semibold text-[#1E3A8A] hover:underline">
                                Daftar Akun Baru
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Bottom Subtle Footer (Mobile) --}}
            <div class="text-center text-xs text-slate-400 lg:hidden">
                &copy; {{ date('Y') }} {{ $schoolName }}
            </div>
            <div class="hidden lg:block"></div>
        </main>
    </div>
</body>
</html>
