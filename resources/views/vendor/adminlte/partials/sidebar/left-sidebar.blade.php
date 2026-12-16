@php
    $authUser = auth()->user();
    $isAdmin = $authUser && $authUser->isAdmin();

    $unreadMessages = 0;
    $pendingPpdb = 0;
    $pendingUsers = 0;

    if ($isAdmin) {
        try {
            $unreadMessages = \App\Models\ContactMessage::where('is_read', false)->count();
            $pendingPpdb = \App\Models\Ppdb::where('status', 'menunggu')->count();
            $pendingUsers = \App\Models\User::where('is_approved', false)->count();
        } catch (\Throwable $e) {
            // Abaikan saat tabel belum tersedia
        }
    }

    $userInitials = collect(explode(' ', trim((string) ($authUser?->name ?? 'A'))))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'A';
@endphp

<aside class="main-sidebar sidebar-modern elevation-3">

    {{-- Sidebar brand logo --}}
    @if(config('adminlte.logo_img_xl'))
        @include('adminlte::partials.common.brand-logo-xl')
    @else
        @include('adminlte::partials.common.brand-logo-xs')
    @endif

    {{-- Sidebar menu --}}
    <div class="sidebar sidebar-modern-scroll">
        {{-- Compact User Identity --}}
        @if($authUser)
            <div class="sidebar-user-card">
                <div class="sidebar-user-avatar">{{ $userInitials }}</div>
                <div class="sidebar-user-meta">
                    <div class="sidebar-user-name" title="{{ $authUser->name }}">{{ $authUser->name }}</div>
                    <div class="sidebar-user-role">
                        <span class="sidebar-role-dot"></span>
                        {{ $isAdmin ? 'Administrator' : 'Penulis' }}
                    </div>
                </div>
            </div>
        @endif

        <nav class="mt-2 pb-4">
            <ul class="nav nav-pills nav-sidebar flex-column sidebar-modern-nav"
                data-widget="treeview" role="menu" data-accordion="false">

                {{-- UTAMA --}}
                <li class="nav-item">
                    <a href="{{ route('admin.dashboard') }}" class="nav-link {{ Request::is('admin/dashboard*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-th-large"></i>
                        <p>Dashboard</p>
                    </a>
                </li>

                {{-- INFORMASI SEKOLAH --}}
                @if($isAdmin)
                    <li class="nav-header">INFORMASI SEKOLAH</li>

                    <li class="nav-item">
                        <a href="{{ route('admin.profiles.edit') }}" class="nav-link {{ Request::is('admin/profiles*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-school"></i>
                            <p>Profil &amp; Visi Misi</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.navigations.edit') }}" class="nav-link {{ Request::is('admin/navigations*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-compass"></i>
                            <p>Navigasi Menu</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.programs.index') }}" class="nav-link {{ Request::is('admin/programs*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-award"></i>
                            <p>Program Unggulan</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.facilities.index') }}" class="nav-link {{ Request::is('admin/facilities*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-building"></i>
                            <p>Fasilitas</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.extracurriculars.index') }}" class="nav-link {{ Request::is('admin/extracurriculars*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-futbol"></i>
                            <p>Ekstrakurikuler</p>
                        </a>
                    </li>
                @endif

                {{-- PUBLIKASI & KONTEN --}}
                <li class="nav-header">PUBLIKASI &amp; KONTEN</li>

                <li class="nav-item">
                    <a href="{{ route('admin.news.index') }}" class="nav-link {{ Request::is('admin/news*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-newspaper"></i>
                        <p>Berita &amp; Artikel</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.agendas.index') }}" class="nav-link {{ Request::is('admin/agendas*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-calendar-alt"></i>
                        <p>Agenda Kegiatan</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.galleries.index') }}" class="nav-link {{ Request::is('admin/galleries*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-images"></i>
                        <p>Galeri Foto</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.downloads.index') }}" class="nav-link {{ Request::is('admin/downloads*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-file-download"></i>
                        <p>Pusat Unduhan</p>
                    </a>
                </li>
                @if($isAdmin)
                    <li class="nav-item">
                        <a href="{{ route('admin.videos.index') }}" class="nav-link {{ Request::is('admin/videos*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-play-circle"></i>
                            <p>Video Profil</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.pages.index') }}" class="nav-link {{ Request::is('admin/pages*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-file-alt"></i>
                            <p>Halaman Kustom</p>
                        </a>
                    </li>
                @endif

                {{-- PPDB & INTERAKSI --}}
                @if($isAdmin)
                    <li class="nav-header">PPDB &amp; INTERAKSI</li>

                    <li class="nav-item">
                        <a href="{{ route('admin.ppdb.index') }}" class="nav-link {{ Request::routeIs('admin.ppdb.index') || Request::routeIs('admin.ppdb.show') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-user-graduate"></i>
                            <p>
                                Data Pendaftar
                                @if($pendingPpdb > 0)
                                    <span class="badge badge-warning right">{{ $pendingPpdb }}</span>
                                @endif
                            </p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.settings.ppdb.edit') }}" class="nav-link {{ Request::is('admin/settings/ppdb*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-sliders-h"></i>
                            <p>Pengaturan PPDB</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.messages.index') }}" class="nav-link {{ Request::is('admin/messages*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-envelope"></i>
                            <p>
                                Pesan Masuk
                                @if($unreadMessages > 0)
                                    <span class="badge badge-danger right">{{ $unreadMessages }}</span>
                                @endif
                            </p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.testimonials.index') }}" class="nav-link {{ Request::is('admin/testimonials*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-quote-left"></i>
                            <p>Testimoni</p>
                        </a>
                    </li>

                    {{-- PENGATURAN SISTEM --}}
                    <li class="nav-header">PENGATURAN SISTEM</li>

                    <li class="nav-item">
                        <a href="{{ route('admin.settings.general.edit') }}" class="nav-link {{ Request::is('admin/settings/general*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-cog"></i>
                            <p>Pengaturan Umum</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.users.index') }}" class="nav-link {{ Request::is('admin/users*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-user-shield"></i>
                            <p>
                                Manajemen Admin
                                @if($pendingUsers > 0)
                                    <span class="badge badge-info right">{{ $pendingUsers }}</span>
                                @endif
                            </p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.backups.index') }}" class="nav-link {{ Request::is('admin/backups*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-database"></i>
                            <p>Backup &amp; Restore</p>
                        </a>
                    </li>
                @endif

            </ul>
        </nav>
    </div>

</aside>
