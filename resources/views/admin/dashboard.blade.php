@extends('adminlte::page')

@section('title', 'Dashboard')

@php
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $hour = now()->hour;
    $greeting = $hour < 11 ? 'Selamat Pagi' : ($hour < 15 ? 'Selamat Siang' : ($hour < 18 ? 'Selamat Sore' : 'Selamat Malam'));

    $totalPpdbSafe = max($countPpdb, 1);
    $pctPending = round(($ppdbPending / $totalPpdbSafe) * 100);
    $pctAccepted = round(($ppdbAccepted / $totalPpdbSafe) * 100);
    $pctRejected = max(0, 100 - $pctPending - $pctAccepted);
    if ($countPpdb === 0) {
        $pctPending = $pctAccepted = $pctRejected = 0;
    }
@endphp

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
        <div>
            <h1 class="m-0 font-weight-bold text-dark" style="font-size: 1.5rem;">Dashboard Utama</h1>
            <small class="text-muted">
                <i class="far fa-calendar-alt mr-1"></i>{{ now()->translatedFormat('l, d F Y') }}
            </small>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ url('/') }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                <i class="fas fa-external-link-alt mr-1"></i> Lihat Website
            </a>
            <a href="{{ route('admin.news.create') }}" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">
                <i class="fas fa-pen mr-1"></i> Tulis Berita
            </a>
        </div>
    </div>
@stop

@section('content')
    <!-- Welcome Hero Banner -->
    <div class="card dash-hero border-0 shadow-sm mb-4 overflow-hidden">
        <div class="card-body p-4">
            <div class="row align-items-center">
                <div class="col-lg-7">
                    <div class="d-flex align-items-center flex-wrap mb-2" style="gap: 8px;">
                        <span class="badge dash-hero-badge">
                            <i class="fas fa-user-shield mr-1"></i> {{ $isAdmin ? 'Administrator' : 'Penulis' }}
                        </span>
                        @if($isAdmin)
                            <span class="badge {{ $ppdbActive ? 'badge-success' : 'badge-secondary' }} px-2 py-1">
                                <i class="fas {{ $ppdbActive ? 'fa-door-open' : 'fa-door-closed' }} mr-1"></i>
                                PPDB {{ $ppdbActive ? 'Dibuka' : 'Ditutup' }}
                            </span>
                            <span class="badge dash-hero-badge">
                                <i class="fas fa-eye mr-1"></i> {{ number_format($visitorCount, 0, ',', '.') }} Pengunjung
                            </span>
                        @endif
                    </div>
                    <h2 class="text-white font-weight-bold mb-1" style="font-size: 1.45rem;">
                        {{ $greeting }}, {{ $user->name }}!
                    </h2>
                    <p class="text-white-50 mb-0" style="font-size: 0.92rem;">
                        {{ $isAdmin
                            ? 'Pantau perkembangan pendaftaran PPDB, publikasi berita, agenda, dan konten website sekolah dari satu panel.'
                            : 'Kelola artikel berita, jadwal agenda kegiatan, dan galeri dokumentasi sekolah dengan mudah.' }}
                    </p>
                </div>
                <div class="col-lg-5 mt-3 mt-lg-0 text-lg-right">
                    <div class="d-flex flex-wrap justify-content-lg-end" style="gap: 8px;">
                        <a href="{{ route('admin.news.create') }}" class="btn btn-light btn-sm font-weight-bold px-3">
                            <i class="fas fa-newspaper text-primary mr-1"></i> + Berita
                        </a>
                        <a href="{{ route('admin.agendas.create') }}" class="btn btn-light btn-sm font-weight-bold px-3">
                            <i class="fas fa-calendar-plus text-warning mr-1"></i> + Agenda
                        </a>
                        <a href="{{ route('admin.galleries.create') }}" class="btn btn-light btn-sm font-weight-bold px-3">
                            <i class="fas fa-images text-info mr-1"></i> + Galeri
                        </a>
                        @if($isAdmin)
                            <a href="{{ route('admin.profiles.edit') }}" class="btn btn-outline-light btn-sm font-weight-bold px-3">
                                <i class="fas fa-school mr-1"></i> Profil
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Actionable Notifications (Admin Only) -->
    @if($isAdmin && ($unreadMessages > 0 || $pendingUsers > 0 || $ppdbPending > 0))
        <div class="row mb-3">
            <div class="col-12">
                <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
                    @if($ppdbPending > 0)
                        <a href="{{ route('admin.ppdb.index') }}" class="dash-alert-pill dash-pill-warning">
                            <i class="fas fa-hourglass-half mr-2"></i>
                            <strong>{{ $ppdbPending }}</strong> pendaftar PPDB menunggu verifikasi
                            <i class="fas fa-chevron-right ml-2 small"></i>
                        </a>
                    @endif
                    @if($unreadMessages > 0)
                        <a href="{{ route('admin.messages.index') }}" class="dash-alert-pill dash-pill-danger">
                            <i class="fas fa-envelope mr-2"></i>
                            <strong>{{ $unreadMessages }}</strong> pesan kontak belum dibaca
                            <i class="fas fa-chevron-right ml-2 small"></i>
                        </a>
                    @endif
                    @if($pendingUsers > 0)
                        <a href="{{ route('admin.users.index') }}" class="dash-alert-pill dash-pill-info">
                            <i class="fas fa-user-clock mr-2"></i>
                            <strong>{{ $pendingUsers }}</strong> akun menunggu persetujuan
                            <i class="fas fa-chevron-right ml-2 small"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- KPI Stat Cards -->
    <div class="row">
        @if($isAdmin)
            <div class="col-xl-3 col-sm-6 mb-3">
                <a href="{{ route('admin.ppdb.index') }}" class="dash-kpi-card card border-0 shadow-sm h-100 mb-0 text-decoration-none">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted text-uppercase font-weight-bold" style="font-size: 0.72rem; letter-spacing: 0.04em;">Total Pendaftar PPDB</div>
                            <div class="h2 font-weight-bold text-dark mb-1 mt-1">{{ number_format($countPpdb, 0, ',', '.') }}</div>
                            <small class="text-primary font-weight-medium">
                                {{ $ppdbPending }} menunggu &middot; {{ $ppdbAccepted }} diterima
                            </small>
                        </div>
                        <div class="dash-kpi-icon bg-soft-primary text-primary">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-xl-3 col-sm-6 mb-3">
                <a href="{{ route('admin.news.index') }}" class="dash-kpi-card card border-0 shadow-sm h-100 mb-0 text-decoration-none">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted text-uppercase font-weight-bold" style="font-size: 0.72rem; letter-spacing: 0.04em;">Total Berita</div>
                            <div class="h2 font-weight-bold text-dark mb-1 mt-1">{{ number_format($countNews, 0, ',', '.') }}</div>
                            <small class="text-success font-weight-medium">
                                {{ $countAgenda }} agenda &middot; {{ $countGallery }} galeri
                            </small>
                        </div>
                        <div class="dash-kpi-icon bg-soft-success text-success">
                            <i class="fas fa-newspaper"></i>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-xl-3 col-sm-6 mb-3">
                <a href="{{ route('admin.programs.index') }}" class="dash-kpi-card card border-0 shadow-sm h-100 mb-0 text-decoration-none">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted text-uppercase font-weight-bold" style="font-size: 0.72rem; letter-spacing: 0.04em;">Program Unggulan</div>
                            <div class="h2 font-weight-bold text-dark mb-1 mt-1">{{ number_format($countProgram, 0, ',', '.') }}</div>
                            <small class="text-warning font-weight-medium">
                                {{ $countExtracurricular }} ekstrakurikuler aktif
                            </small>
                        </div>
                        <div class="dash-kpi-icon bg-soft-warning text-warning">
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-xl-3 col-sm-6 mb-3">
                <a href="{{ route('admin.facilities.index') }}" class="dash-kpi-card card border-0 shadow-sm h-100 mb-0 text-decoration-none">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted text-uppercase font-weight-bold" style="font-size: 0.72rem; letter-spacing: 0.04em;">Total Fasilitas</div>
                            <div class="h2 font-weight-bold text-dark mb-1 mt-1">{{ number_format($countFacility, 0, ',', '.') }}</div>
                            <small class="text-info font-weight-medium">
                                Sarana &amp; prasarana sekolah
                            </small>
                        </div>
                        <div class="dash-kpi-icon bg-soft-info text-info">
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                </a>
            </div>
        @else
            <div class="col-md-4 mb-3">
                <a href="{{ route('admin.news.index') }}" class="dash-kpi-card card border-0 shadow-sm h-100 mb-0 text-decoration-none">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted text-uppercase font-weight-bold" style="font-size: 0.72rem; letter-spacing: 0.04em;">Total Berita</div>
                            <div class="h2 font-weight-bold text-dark mb-1 mt-1">{{ number_format($countNews, 0, ',', '.') }}</div>
                            <small class="text-success font-weight-medium">Kelola artikel berita &rarr;</small>
                        </div>
                        <div class="dash-kpi-icon bg-soft-success text-success">
                            <i class="fas fa-newspaper"></i>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-4 mb-3">
                <a href="{{ route('admin.agendas.index') }}" class="dash-kpi-card card border-0 shadow-sm h-100 mb-0 text-decoration-none">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted text-uppercase font-weight-bold" style="font-size: 0.72rem; letter-spacing: 0.04em;">Total Agenda</div>
                            <div class="h2 font-weight-bold text-dark mb-1 mt-1">{{ number_format($countAgenda, 0, ',', '.') }}</div>
                            <small class="text-warning font-weight-medium">Kelola jadwal kegiatan &rarr;</small>
                        </div>
                        <div class="dash-kpi-icon bg-soft-warning text-warning">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-4 mb-3">
                <a href="{{ route('admin.galleries.index') }}" class="dash-kpi-card card border-0 shadow-sm h-100 mb-0 text-decoration-none">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted text-uppercase font-weight-bold" style="font-size: 0.72rem; letter-spacing: 0.04em;">Total Foto Galeri</div>
                            <div class="h2 font-weight-bold text-dark mb-1 mt-1">{{ number_format($countGallery, 0, ',', '.') }}</div>
                            <small class="text-info font-weight-medium">Kelola dokumentasi foto &rarr;</small>
                        </div>
                        <div class="dash-kpi-icon bg-soft-info text-info">
                            <i class="fas fa-images"></i>
                        </div>
                    </div>
                </a>
            </div>
        @endif
    </div>

    <!-- Main Content Row -->
    <div class="row mt-1">
        @if($isAdmin)
            <!-- Left Column (PPDB Selection Summary + Recent Applicants + Quick Access) -->
            <section class="col-lg-7">
                <!-- Ringkasan Seleksi PPDB -->
                <div class="card border-0 shadow-sm dash-card mb-4">
                    <div class="card-header dash-card-header bg-white border-0 d-flex justify-content-between align-items-center pt-3 pb-2">
                        <h3 class="card-title font-weight-bold text-dark mb-0">
                            <i class="fas fa-chart-pie text-primary mr-2"></i>Ringkasan Seleksi PPDB
                        </h3>
                        <a href="{{ route('admin.settings.ppdb.edit') }}" class="btn btn-xs btn-outline-secondary rounded-pill px-2">
                            <i class="fas fa-sliders-h mr-1"></i> Form Builder
                        </a>
                    </div>
                    <div class="card-body pt-2">
                        <div class="progress rounded-pill mb-3" style="height: 10px; background-color: #eef2f7;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $pctAccepted }}%" title="Diterima: {{ $ppdbAccepted }}"></div>
                            <div class="progress-bar bg-warning" role="progressbar" style="width: {{ $pctPending }}%" title="Menunggu: {{ $ppdbPending }}"></div>
                            <div class="progress-bar bg-danger" role="progressbar" style="width: {{ $pctRejected }}%" title="Ditolak: {{ $ppdbRejected }}"></div>
                        </div>
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="p-2 rounded bg-light">
                                    <div class="h5 font-weight-bold text-warning mb-0">{{ $ppdbPending }}</div>
                                    <small class="text-muted">Menunggu ({{ $pctPending }}%)</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded bg-light">
                                    <div class="h5 font-weight-bold text-success mb-0">{{ $ppdbAccepted }}</div>
                                    <small class="text-muted">Diterima ({{ $pctAccepted }}%)</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded bg-light">
                                    <div class="h5 font-weight-bold text-danger mb-0">{{ $ppdbRejected }}</div>
                                    <small class="text-muted">Ditolak ({{ $pctRejected }}%)</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Data PPDB Terbaru -->
                <div class="card border-0 shadow-sm dash-card mb-4">
                    <div class="card-header dash-card-header bg-white border-0 d-flex justify-content-between align-items-center pt-3 pb-2">
                        <h3 class="card-title font-weight-bold text-dark mb-0">
                            <i class="fas fa-user-graduate text-info mr-2"></i>Pendaftar PPDB Terbaru
                        </h3>
                        <a href="{{ route('admin.ppdb.index') }}" class="btn btn-xs btn-outline-primary rounded-pill px-3">
                            Lihat Semua <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 dash-table">
                                <thead class="bg-light text-muted text-uppercase" style="font-size: 0.72rem;">
                                    <tr>
                                        <th class="border-top-0 pl-3">No. Daftar</th>
                                        @forelse($featuredFields as $field)
                                            <th class="border-top-0">{{ $field->label }}</th>
                                        @empty
                                            <th class="border-top-0">Ringkasan Data</th>
                                        @endforelse
                                        <th class="border-top-0">Status</th>
                                        <th class="border-top-0 pr-3 text-right">Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentPpdb as $ppdb)
                                        <tr>
                                            <td class="pl-3">
                                                <a href="{{ route('admin.ppdb.show', $ppdb->id) }}" class="badge badge-soft-primary font-weight-bold px-2 py-1">
                                                    {{ $ppdb->nomor }}
                                                </a>
                                            </td>
                                            @forelse($featuredFields as $field)
                                                @php
                                                    $val = $ppdb->form_data[$field->name] ?? '-';
                                                    if (is_array($val)) {
                                                        $val = implode(', ', $val);
                                                    }
                                                @endphp
                                                <td class="font-weight-medium text-dark">{{ $val ?: '-' }}</td>
                                            @empty
                                                @php
                                                    $previewValues = is_array($ppdb->form_data)
                                                        ? array_slice(array_values(array_filter($ppdb->form_data, fn ($v) => !is_array($v) && $v !== null && $v !== '')), 0, 2)
                                                        : [];
                                                @endphp
                                                <td class="font-weight-medium text-dark">{{ !empty($previewValues) ? implode(' - ', $previewValues) : '-' }}</td>
                                            @endforelse
                                            <td>
                                                @if($ppdb->status == 'diterima')
                                                    <span class="badge badge-soft-success px-2 py-1">Diterima</span>
                                                @elseif($ppdb->status == 'ditolak')
                                                    <span class="badge badge-soft-danger px-2 py-1">Ditolak</span>
                                                @else
                                                    <span class="badge badge-soft-warning px-2 py-1">Menunggu</span>
                                                @endif
                                            </td>
                                            <td class="pr-3 text-right text-muted small">{{ $ppdb->created_at->diffForHumans() }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ max($featuredFields->count(), 1) + 3 }}" class="text-center text-muted py-4">
                                                <i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                                                Belum ada data pendaftar PPDB.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Pintasan Modul Admin -->
                <div class="card border-0 shadow-sm dash-card mb-4">
                    <div class="card-header bg-white border-0 pt-3 pb-2">
                        <h3 class="card-title font-weight-bold text-dark mb-0">
                            <i class="fas fa-th-large text-secondary mr-2"></i>Pintasan Pengaturan &amp; Konten
                        </h3>
                    </div>
                    <div class="card-body pt-2">
                        <div class="row">
                            <div class="col-6 col-sm-4 mb-2">
                                <a href="{{ route('admin.settings.general.edit') }}" class="dash-shortcut">
                                    <i class="fas fa-cogs text-primary"></i>
                                    <span>Pengaturan Umum</span>
                                </a>
                            </div>
                            <div class="col-6 col-sm-4 mb-2">
                                <a href="{{ route('admin.navigations.edit') }}" class="dash-shortcut">
                                    <i class="fas fa-sitemap text-info"></i>
                                    <span>Menu Navigasi</span>
                                </a>
                            </div>
                            <div class="col-6 col-sm-4 mb-2">
                                <a href="{{ route('admin.extracurriculars.index') }}" class="dash-shortcut">
                                    <i class="fas fa-running text-success"></i>
                                    <span>Ekstrakurikuler</span>
                                </a>
                            </div>
                            <div class="col-6 col-sm-4 mb-2">
                                <a href="{{ route('admin.videos.index') }}" class="dash-shortcut">
                                    <i class="fas fa-video text-danger"></i>
                                    <span>Video Profil</span>
                                </a>
                            </div>
                            <div class="col-6 col-sm-4 mb-2">
                                <a href="{{ route('admin.pages.index') }}" class="dash-shortcut">
                                    <i class="fas fa-file-alt text-warning"></i>
                                    <span>Halaman Kustom</span>
                                </a>
                            </div>
                            <div class="col-6 col-sm-4 mb-2">
                                <a href="{{ route('admin.backups.index') }}" class="dash-shortcut">
                                    <i class="fas fa-database text-secondary"></i>
                                    <span>Backup &amp; Restore</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <!-- Right Column (Agenda Terdekat + Berita Terbaru) -->
        <section class="{{ $isAdmin ? 'col-lg-5' : 'col-lg-12' }}">
            <div class="row">
                <!-- Agenda Terdekat -->
                <div class="{{ $isAdmin ? 'col-12' : 'col-lg-6' }}">
                    <div class="card border-0 shadow-sm dash-card mb-4">
                        <div class="card-header dash-card-header bg-white border-0 d-flex justify-content-between align-items-center pt-3 pb-2">
                            <h3 class="card-title font-weight-bold text-dark mb-0">
                                <i class="fas fa-calendar-check text-warning mr-2"></i>Agenda Terdekat
                            </h3>
                            <a href="{{ route('admin.agendas.index') }}" class="btn btn-xs btn-outline-secondary rounded-pill px-2">
                                Semua <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                        <div class="card-body pt-1 pb-2">
                            @forelse($recentAgenda as $agenda)
                                @php
                                    $agendaDate = \Carbon\Carbon::parse($agenda->date);
                                    $isToday = $agendaDate->isToday();
                                    $isPast = $agendaDate->copy()->endOfDay()->isPast();
                                @endphp
                                <a href="{{ route('admin.agendas.edit', $agenda->id) }}" class="dash-agenda-item d-flex align-items-start text-decoration-none">
                                    <div class="dash-date-box {{ $isPast ? 'is-past' : ($isToday ? 'is-today' : '') }} mr-3">
                                        <span class="day">{{ $agendaDate->format('d') }}</span>
                                        <span class="month">{{ $agendaDate->translatedFormat('M') }}</span>
                                    </div>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="dash-item-title font-weight-bold text-dark">
                                            {{ $agenda->title }}
                                        </div>
                                        <div class="small text-muted dash-item-meta mt-1">
                                            <span><i class="far fa-clock mr-1"></i>{{ $agenda->time }}</span>
                                            <span>&middot;</span>
                                            <span><i class="fas fa-map-marker-alt mr-1"></i>{{ $agenda->location }}</span>
                                            @if($isToday)
                                                <span class="badge badge-soft-success">Hari Ini</span>
                                            @elseif($isPast)
                                                <span class="badge badge-light border text-muted">Selesai</span>
                                            @endif
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="text-center text-muted py-4">
                                    <i class="far fa-calendar-times fa-2x mb-2 d-block opacity-50"></i>
                                    Belum ada agenda terdekat.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Berita Terbaru -->
                <div class="{{ $isAdmin ? 'col-12' : 'col-lg-6' }}">
                    <div class="card border-0 shadow-sm dash-card mb-4">
                        <div class="card-header dash-card-header bg-white border-0 d-flex justify-content-between align-items-center pt-3 pb-2">
                            <h3 class="card-title font-weight-bold text-dark mb-0">
                                <i class="fas fa-newspaper text-success mr-2"></i>Berita Terbaru
                            </h3>
                            <a href="{{ route('admin.news.index') }}" class="btn btn-xs btn-outline-secondary rounded-pill px-2">
                                Semua <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                        <div class="card-body pt-1 pb-2">
                            @forelse($recentNews as $news)
                                <a href="{{ route('admin.news.edit', $news->id) }}" class="dash-news-item d-flex align-items-start text-decoration-none">
                                    <img
                                        src="{{ $news->image_url }}"
                                        alt="{{ $news->title }}"
                                        class="dash-news-thumb mr-3"
                                        loading="lazy"
                                    >
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="dash-item-title font-weight-bold text-dark">
                                            {{ $news->title }}
                                        </div>
                                        <div class="small text-muted dash-item-meta mt-1">
                                            @if($news->category)
                                                <span class="badge badge-soft-warning">{{ $news->category->name }}</span>
                                            @endif
                                            <span><i class="far fa-calendar mr-1"></i>{{ \Carbon\Carbon::parse($news->date)->translatedFormat('d M Y') }}</span>
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="text-center text-muted py-4">
                                    <i class="far fa-newspaper fa-2x mb-2 d-block opacity-50"></i>
                                    Belum ada berita diterbitkan.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@stop

@section('css')
    <style>
        .dash-hero {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 65%, #1d4ed8 100%);
            border-radius: 14px;
            position: relative;
        }
        .dash-hero-badge {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            font-weight: 600;
            padding: 0.35rem 0.65rem;
            border-radius: 999px;
        }
        .dash-card, .dash-kpi-card {
            border-radius: 12px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .dash-kpi-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 0.5rem 1.25rem rgba(15, 23, 42, 0.08) !important;
        }
        .dash-kpi-icon {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            flex-shrink: 0;
        }
        .bg-soft-primary { background-color: rgba(30, 58, 138, 0.12); }
        .bg-soft-success { background-color: rgba(40, 167, 69, 0.12); }
        .bg-soft-warning { background-color: rgba(245, 158, 11, 0.16); }
        .bg-soft-info    { background-color: rgba(23, 162, 184, 0.12); }

        .badge-soft-primary { background-color: #e0e7ff; color: #1e3a8a; }
        .badge-soft-success { background-color: #dcfce7; color: #166534; }
        .badge-soft-warning { background-color: #fef3c7; color: #92400e; }
        .badge-soft-danger  { background-color: #fee2e2; color: #991b1b; }

        .dash-alert-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 0.9rem;
            border-radius: 999px;
            font-size: 0.85rem;
            text-decoration: none !important;
            transition: opacity 0.2s ease, transform 0.15s ease;
        }
        .dash-alert-pill:hover {
            transform: translateY(-1px);
            opacity: 0.92;
        }
        .dash-pill-warning { background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .dash-pill-danger  { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .dash-pill-info    { background-color: #e0f2fe; color: #075985; border: 1px solid #bae6fd; }

        .dash-table td, .dash-table th {
            vertical-align: middle;
            padding: 0.75rem 0.65rem;
        }
        .dash-card-header::after {
            display: none !important;
        }
        .min-w-0 {
            min-width: 0 !important;
            overflow: hidden;
        }
        .dash-item-title {
            font-size: 0.92rem;
            line-height: 1.38;
            white-space: normal;
            word-break: break-word;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .dash-item-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            line-height: 1.4;
        }
        .dash-agenda-item, .dash-news-item {
            padding: 0.75rem 0.6rem;
            border-bottom: 1px solid #f1f5f9;
            border-radius: 8px;
            transition: background-color 0.15s ease;
        }
        .dash-agenda-item:last-child, .dash-news-item:last-child {
            border-bottom: 0;
        }
        .dash-agenda-item:hover, .dash-news-item:hover {
            background-color: #f8fafc;
        }
        .dash-date-box {
            width: 46px;
            height: 46px;
            border-radius: 10px;
            background: #eff6ff;
            color: #1e3a8a;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            line-height: 1.05;
            margin-top: 2px;
        }
        .dash-date-box .day { font-size: 1.05rem; font-weight: 700; }
        .dash-date-box .month { font-size: 0.65rem; text-transform: uppercase; font-weight: 600; }
        .dash-date-box.is-today { background: #dcfce7; color: #166534; }
        .dash-date-box.is-past  { background: #f1f5f9; color: #64748b; }

        .dash-news-thumb {
            width: 64px;
            height: 48px;
            border-radius: 8px;
            object-fit: cover;
            flex-shrink: 0;
            background: #f1f5f9;
            margin-top: 2px;
        }
        .dash-shortcut {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0.65rem 0.75rem;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #1e293b;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none !important;
            transition: all 0.15s ease;
        }
        .dash-shortcut:hover {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1e3a8a;
            transform: translateY(-1px);
        }
    </style>
@stop
