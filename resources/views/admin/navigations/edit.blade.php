@extends('adminlte::page')

@section('title', 'Pengaturan Navigasi')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1 class="m-0"><i class="fas fa-sitemap mr-2 text-primary"></i>Pengaturan Navigasi</h1>
        <button type="submit" form="navigationForm" class="btn btn-success shadow-sm">
            <i class="fas fa-save mr-1"></i> Simpan Pengaturan Navigasi
        </button>
    </div>
@stop

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
            <h5 class="mb-2"><i class="icon fas fa-exclamation-triangle"></i> Periksa Kembali Input Anda</h5>
            <ul class="mb-0 pl-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $defaultHeaderMenus = [
            ['title' => 'Beranda', 'url' => '/', 'is_dropdown' => false, 'children' => []],
            ['title' => 'Profil', 'url' => '', 'is_dropdown' => true, 'children' => [
                ['title' => 'Visi & Misi', 'url' => '/profil'],
                ['title' => 'Sambutan Kepala Sekolah', 'url' => '/profil'],
                ['title' => 'Fasilitas', 'url' => '/fasilitas'],
            ]],
            ['title' => 'Akademik', 'url' => '', 'is_dropdown' => true, 'children' => [
                ['title' => 'Program Unggulan', 'url' => '/program'],
                ['title' => 'Ekstrakurikuler', 'url' => '/ekstrakurikuler'],
            ]],
            ['title' => 'Berita', 'url' => '/berita', 'is_dropdown' => false, 'children' => []],
            ['title' => 'Galeri', 'url' => '/galeri', 'is_dropdown' => false, 'children' => []],
            ['title' => 'Agenda', 'url' => '/agenda', 'is_dropdown' => false, 'children' => []],
            ['title' => 'Kontak', 'url' => '/kontak', 'is_dropdown' => false, 'children' => []],
        ];

        // Properly decode old() JSON string so validation failures never double-encode menus
        $oldHeaderJson = old('header_navigations_json');
        if (is_string($oldHeaderJson) && trim($oldHeaderJson) !== '') {
            $decodedOld = json_decode($oldHeaderJson, true);
            $initialHeaderMenus = is_array($decodedOld) && count($decodedOld) > 0 ? $decodedOld : $defaultHeaderMenus;
        } else {
            $initialHeaderMenus = is_array($profile->header_navigations) && count($profile->header_navigations) > 0
                ? $profile->header_navigations
                : $defaultHeaderMenus;
        }

        // Footer navigations (handle old() safely)
        if (is_array(old('nav_title'))) {
            $footerNavs = [];
            foreach (old('nav_title') as $idx => $t) {
                $footerNavs[] = ['title' => $t, 'url' => old('nav_url')[$idx] ?? ''];
            }
        } else {
            $footerNavs = is_array($profile->footer_navigations) && count($profile->footer_navigations) > 0
                ? $profile->footer_navigations
                : [
                    ['title' => 'Beranda', 'url' => '/#home'],
                    ['title' => 'Profil Sekolah', 'url' => '/profil'],
                    ['title' => 'Program Unggulan', 'url' => '/program'],
                    ['title' => 'Berita', 'url' => '/berita'],
                    ['title' => 'Kontak', 'url' => '/kontak'],
                ];
        }

        // Footer related links (handle old() safely)
        if (is_array(old('link_title'))) {
            $footerLinks = [];
            foreach (old('link_title') as $idx => $t) {
                $footerLinks[] = ['title' => $t, 'url' => old('link_url')[$idx] ?? ''];
            }
        } else {
            $footerLinks = is_array($profile->footer_related_links) && count($profile->footer_related_links) > 0
                ? $profile->footer_related_links
                : [
                    ['title' => 'Kemdikbud RI', 'url' => 'https://www.kemdikbud.go.id'],
                    ['title' => 'Dapodik', 'url' => 'https://dapo.kemdikbud.go.id'],
                ];
        }

        $groupedQuickLinks = collect($quickLinks)->groupBy('group');
    @endphp

    <!-- Autocomplete URL untuk semua input link -->
    <datalist id="quickLinksList">
        @foreach($quickLinks as $ql)
            <option value="{{ $ql['url'] }}">{{ $ql['title'] }} ({{ $ql['group'] }})</option>
        @endforeach
    </datalist>

    <form id="navigationForm" action="{{ route('admin.navigations.update') }}" method="POST">
        @csrf
        @method('PUT')
        <input type="hidden" name="header_navigations_json" id="header_navigations_json" value="">

        <div class="card card-primary card-outline card-outline-tabs shadow-sm">
            <div class="card-header p-0 border-bottom-0">
                <ul class="nav nav-tabs" id="navTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="tab-header-link" data-toggle="pill" href="#tab-header" role="tab" aria-controls="tab-header" aria-selected="true">
                            <i class="fas fa-bars mr-1"></i> Menu Atas (Navbar)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-footer-link" data-toggle="pill" href="#tab-footer" role="tab" aria-controls="tab-footer" aria-selected="false">
                            <i class="fas fa-shoe-prints mr-1"></i> Footer (Navigasi &amp; Link Terkait)
                        </a>
                    </li>
                </ul>
            </div>

            <div class="card-body">
                <div class="tab-content" id="navTabsContent">

                    <!-- TAB 1: MENU ATAS (NAVBAR) -->
                    <div class="tab-pane fade show active" id="tab-header" role="tabpanel" aria-labelledby="tab-header-link">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 10px;">
                            <p class="text-sm text-muted mb-0">
                                Atur urutan &amp; struktur menu navigasi utama (tunggal maupun <em>dropdown</em>). Gunakan tombol <strong>&#9650;/&#9660;</strong> untuk memindahkan posisi.
                            </p>
                            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                <div class="input-group input-group-sm" style="width: auto;">
                                    <select id="quickAddPageSelect" class="form-control">
                                        <option value="">-- Sisipkan Halaman Cepat --</option>
                                        @foreach($groupedQuickLinks as $groupName => $items)
                                            <optgroup label="{{ $groupName }}">
                                                @foreach($items as $ql)
                                                    <option value="{{ $ql['url'] }}" data-title="{{ $ql['title'] }}">{{ $ql['title'] }} ({{ $ql['url'] }})</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" id="btnQuickAddHeader" class="btn btn-info">
                                            <i class="fas fa-plus"></i> Sisipkan
                                        </button>
                                    </div>
                                </div>

                                <button type="button" id="btnAddHeaderMenu" class="btn btn-sm btn-primary">
                                    <i class="fas fa-plus mr-1"></i> Tambah Menu Kosong
                                </button>

                                <button type="button" id="btnResetHeaderDefault" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-undo mr-1"></i> Reset Default
                                </button>
                            </div>
                        </div>

                        <!-- Pratinjau Baris Menu -->
                        <div class="bg-light border rounded px-3 py-2 mb-3">
                            <small class="text-muted text-uppercase font-weight-bold d-block mb-1">Pratinjau Urutan Navbar:</small>
                            <div id="headerPreviewBar" class="d-flex flex-wrap align-items-center" style="gap: 6px;"></div>
                        </div>

                        <!-- Daftar Editor Menu Utama -->
                        <div id="headerMenuContainer"></div>
                    </div>

                    <!-- TAB 2: FOOTER -->
                    <div class="tab-pane fade" id="tab-footer" role="tabpanel" aria-labelledby="tab-footer-link">
                        <div class="row">
                            <!-- Kolom Navigasi Footer -->
                            <div class="col-lg-6 mb-4 mb-lg-0">
                                <div class="border rounded p-3 h-100 bg-light">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div>
                                            <h5 class="font-weight-bold mb-0"><i class="fas fa-compass mr-1 text-primary"></i> Menu Navigasi Footer</h5>
                                            <small class="text-muted">Tautan internal sekolah di kolom Navigasi footer.</small>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-primary" id="btn-add-nav">
                                            <i class="fas fa-plus mr-1"></i> Tambah
                                        </button>
                                    </div>

                                    <div id="nav-container">
                                        @foreach($footerNavs as $nav)
                                            <div class="input-group input-group-sm mb-2 nav-row">
                                                <div class="input-group-prepend">
                                                    <button type="button" class="btn btn-outline-secondary btn-move-up" title="Naik"><i class="fas fa-arrow-up"></i></button>
                                                    <button type="button" class="btn btn-outline-secondary btn-move-down" title="Turun"><i class="fas fa-arrow-down"></i></button>
                                                </div>
                                                <input type="text" name="nav_title[]" class="form-control" value="{{ $nav['title'] ?? '' }}" placeholder="Judul Link (misal: Beranda)">
                                                <input type="text" name="nav_url[]" class="form-control" list="quickLinksList" value="{{ $nav['url'] ?? '' }}" placeholder="URL (misal: /profil)">
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-outline-danger btn-remove-nav" title="Hapus"><i class="fas fa-times"></i></button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <!-- Kolom Link Terkait Footer -->
                            <div class="col-lg-6">
                                <div class="border rounded p-3 h-100 bg-light">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div>
                                            <h5 class="font-weight-bold mb-0"><i class="fas fa-external-link-alt mr-1 text-info"></i> Link Terkait (Eksternal)</h5>
                                            <small class="text-muted">Tautan instansi terkait (Kemdikbud, Dapodik, Dinas, dll).</small>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-info" id="btn-add-link">
                                            <i class="fas fa-plus mr-1"></i> Tambah
                                        </button>
                                    </div>

                                    <div id="link-container">
                                        @foreach($footerLinks as $link)
                                            <div class="input-group input-group-sm mb-2 link-row">
                                                <div class="input-group-prepend">
                                                    <button type="button" class="btn btn-outline-secondary btn-move-up" title="Naik"><i class="fas fa-arrow-up"></i></button>
                                                    <button type="button" class="btn btn-outline-secondary btn-move-down" title="Turun"><i class="fas fa-arrow-down"></i></button>
                                                </div>
                                                <input type="text" name="link_title[]" class="form-control" value="{{ $link['title'] ?? '' }}" placeholder="Judul Link (misal: Kemdikbud)">
                                                <input type="text" name="link_url[]" class="form-control" value="{{ $link['url'] ?? '' }}" placeholder="URL (misal: https://...)">
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-outline-danger btn-remove-link" title="Hapus"><i class="fas fa-times"></i></button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <small class="text-muted"><i class="fas fa-shield-alt mr-1"></i> Hanya URL aman (<code>/</code>, <code>#</code>, <code>https://</code>, <code>http://</code>) yang diizinkan.</small>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save mr-1"></i> Simpan Pengaturan Navigasi
                </button>
            </div>
        </div>
    </form>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            const DEFAULT_HEADER_MENUS = {{ \Illuminate\Support\Js::from($defaultHeaderMenus) }};
            let headerMenus = {{ \Illuminate\Support\Js::from($initialHeaderMenus) }};

            // Normalize shape safely
            headerMenus = (Array.isArray(headerMenus) ? headerMenus : []).map(m => ({
                title: String(m.title || ''),
                url: String(m.url || ''),
                is_dropdown: Boolean(m.is_dropdown),
                children: Array.isArray(m.children)
                    ? m.children.map(c => ({ title: String(c.title || ''), url: String(c.url || '') }))
                    : []
            }));

            function escapeHtml(str) {
                return String(str || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function syncHiddenJson() {
                $('#header_navigations_json').val(JSON.stringify(headerMenus));
                renderPreview();
            }

            function renderPreview() {
                const $bar = $('#headerPreviewBar');
                $bar.empty();
                if (!headerMenus.length) {
                    $bar.html('<span class="text-muted small">Belum ada menu utama.</span>');
                    return;
                }
                headerMenus.forEach(m => {
                    const label = m.title.trim() || '(Tanpa Judul)';
                    const icon = m.is_dropdown ? ' <i class="fas fa-caret-down ml-1"></i>' : '';
                    const badgeClass = m.is_dropdown ? 'badge-info' : 'badge-primary';
                    $bar.append(`<span class="badge ${badgeClass} px-2 py-1">${escapeHtml(label)}${icon}</span>`);
                });
            }

            function renderHeaderMenus() {
                const $container = $('#headerMenuContainer');
                $container.empty();

                if (!headerMenus.length) {
                    $container.html('<div class="alert alert-light border text-center text-muted">Belum ada menu. Klik <strong>Tambah Menu Kosong</strong> atau <strong>Sisipkan Halaman Cepat</strong>.</div>');
                    syncHiddenJson();
                    return;
                }

                headerMenus.forEach((menu, index) => {
                    const isFirst = index === 0;
                    const isLast = index === headerMenus.length - 1;

                    let childrenHtml = '';
                    if (menu.is_dropdown) {
                        const childRows = (menu.children || []).map((child, childIndex) => {
                            const cFirst = childIndex === 0;
                            const cLast = childIndex === menu.children.length - 1;
                            return `
                                <div class="input-group input-group-sm mb-2">
                                    <div class="input-group-prepend">
                                        <button type="button" class="btn btn-outline-secondary btn-child-up" data-p="${index}" data-c="${childIndex}" ${cFirst ? 'disabled' : ''} title="Naik"><i class="fas fa-arrow-up"></i></button>
                                        <button type="button" class="btn btn-outline-secondary btn-child-down" data-p="${index}" data-c="${childIndex}" ${cLast ? 'disabled' : ''} title="Turun"><i class="fas fa-arrow-down"></i></button>
                                    </div>
                                    <input type="text" class="form-control child-title" data-p="${index}" data-c="${childIndex}" value="${escapeHtml(child.title)}" placeholder="Judul Sub-Menu">
                                    <input type="text" class="form-control child-url" list="quickLinksList" data-p="${index}" data-c="${childIndex}" value="${escapeHtml(child.url)}" placeholder="URL Sub-Menu (misal: /profil)">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-danger btn-child-remove" data-p="${index}" data-c="${childIndex}" title="Hapus sub-menu"><i class="fas fa-times"></i></button>
                                    </div>
                                </div>
                            `;
                        }).join('');

                        childrenHtml = `
                            <div class="pl-3 border-left ml-2 mt-2">
                                <label class="text-xs font-weight-bold text-info d-block mb-2">Sub-Menu (Anak Menu):</label>
                                ${childRows || '<p class="text-xs text-muted mb-2">Belum ada sub-menu.</p>'}
                                <button type="button" class="btn btn-xs btn-outline-info btn-child-add" data-p="${index}">
                                    <i class="fas fa-plus mr-1"></i> Tambah Sub-Menu
                                </button>
                            </div>
                        `;
                    }

                    const cardHtml = `
                        <div class="border rounded bg-light p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="font-weight-bold text-dark">
                                    <span class="badge badge-secondary mr-1">#${index + 1}</span>
                                    ${escapeHtml(menu.title || 'Menu Baru')}
                                </span>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary btn-menu-up" data-i="${index}" ${isFirst ? 'disabled' : ''} title="Pindah ke atas"><i class="fas fa-arrow-up"></i></button>
                                    <button type="button" class="btn btn-outline-secondary btn-menu-down" data-i="${index}" ${isLast ? 'disabled' : ''} title="Pindah ke bawah"><i class="fas fa-arrow-down"></i></button>
                                    <button type="button" class="btn btn-outline-danger btn-menu-remove" data-i="${index}" title="Hapus menu"><i class="fas fa-trash"></i></button>
                                </div>
                            </div>

                            <div class="row align-items-end">
                                <div class="col-md-4">
                                    <div class="form-group mb-2">
                                        <label class="text-xs mb-1">Judul Menu</label>
                                        <input type="text" class="form-control form-control-sm menu-title" data-i="${index}" value="${escapeHtml(menu.title)}" placeholder="Misal: Beranda">
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <div class="form-group mb-2 ${menu.is_dropdown ? 'd-none' : ''}">
                                        <label class="text-xs mb-1">URL / Link</label>
                                        <input type="text" class="form-control form-control-sm menu-url" list="quickLinksList" data-i="${index}" value="${escapeHtml(menu.url)}" placeholder="Misal: /berita atau /halaman/sejarah">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-2">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input menu-dropdown-toggle" id="is_dropdown_${index}" data-i="${index}" ${menu.is_dropdown ? 'checked' : ''}>
                                            <label class="custom-control-label text-xs" for="is_dropdown_${index}">Jadikan Dropdown</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            ${childrenHtml}
                        </div>
                    `;
                    $container.append(cardHtml);
                });

                syncHiddenJson();
            }

            // Event bindings for Header Menu Builder
            const $headerContainer = $('#headerMenuContainer');

            $headerContainer.on('input', '.menu-title', function () {
                const i = Number($(this).data('i'));
                headerMenus[i].title = $(this).val();
                syncHiddenJson();
            });

            $headerContainer.on('input', '.menu-url', function () {
                const i = Number($(this).data('i'));
                headerMenus[i].url = $(this).val();
                syncHiddenJson();
            });

            $headerContainer.on('change', '.menu-dropdown-toggle', function () {
                const i = Number($(this).data('i'));
                headerMenus[i].is_dropdown = $(this).is(':checked');
                if (headerMenus[i].is_dropdown && !headerMenus[i].children.length) {
                    headerMenus[i].children.push({ title: '', url: '' });
                }
                renderHeaderMenus();
            });

            $headerContainer.on('click', '.btn-menu-up', function () {
                const i = Number($(this).data('i'));
                if (i > 0) {
                    [headerMenus[i - 1], headerMenus[i]] = [headerMenus[i], headerMenus[i - 1]];
                    renderHeaderMenus();
                }
            });

            $headerContainer.on('click', '.btn-menu-down', function () {
                const i = Number($(this).data('i'));
                if (i < headerMenus.length - 1) {
                    [headerMenus[i + 1], headerMenus[i]] = [headerMenus[i], headerMenus[i + 1]];
                    renderHeaderMenus();
                }
            });

            $headerContainer.on('click', '.btn-menu-remove', function () {
                const i = Number($(this).data('i'));
                Swal.fire({
                    title: 'Hapus menu ini?',
                    text: headerMenus[i].title || 'Menu #' + (i + 1),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then((res) => {
                    if (res.isConfirmed) {
                        headerMenus.splice(i, 1);
                        renderHeaderMenus();
                    }
                });
            });

            $headerContainer.on('click', '.btn-child-add', function () {
                const p = Number($(this).data('p'));
                headerMenus[p].children.push({ title: '', url: '' });
                renderHeaderMenus();
            });

            $headerContainer.on('input', '.child-title', function () {
                const p = Number($(this).data('p'));
                const c = Number($(this).data('c'));
                headerMenus[p].children[c].title = $(this).val();
                syncHiddenJson();
            });

            $headerContainer.on('input', '.child-url', function () {
                const p = Number($(this).data('p'));
                const c = Number($(this).data('c'));
                headerMenus[p].children[c].url = $(this).val();
                syncHiddenJson();
            });

            $headerContainer.on('click', '.btn-child-up', function () {
                const p = Number($(this).data('p'));
                const c = Number($(this).data('c'));
                if (c > 0) {
                    const arr = headerMenus[p].children;
                    [arr[c - 1], arr[c]] = [arr[c], arr[c - 1]];
                    renderHeaderMenus();
                }
            });

            $headerContainer.on('click', '.btn-child-down', function () {
                const p = Number($(this).data('p'));
                const c = Number($(this).data('c'));
                const arr = headerMenus[p].children;
                if (c < arr.length - 1) {
                    [arr[c + 1], arr[c]] = [arr[c], arr[c + 1]];
                    renderHeaderMenus();
                }
            });

            $headerContainer.on('click', '.btn-child-remove', function () {
                const p = Number($(this).data('p'));
                const c = Number($(this).data('c'));
                headerMenus[p].children.splice(c, 1);
                renderHeaderMenus();
            });

            $('#btnAddHeaderMenu').on('click', function () {
                headerMenus.push({ title: '', url: '', is_dropdown: false, children: [] });
                renderHeaderMenus();
            });

            $('#btnQuickAddHeader').on('click', function () {
                const $sel = $('#quickAddPageSelect');
                const url = $sel.val();
                const title = $sel.find('option:selected').data('title');
                if (!url) return;
                headerMenus.push({ title: String(title || ''), url: String(url), is_dropdown: false, children: [] });
                $sel.val('');
                renderHeaderMenus();
            });

            $('#btnResetHeaderDefault').on('click', function () {
                Swal.fire({
                    title: 'Reset Menu ke Standar?',
                    text: 'Susunan menu atas akan dikembalikan ke menu standar (belum tersimpan sampai Anda klik Simpan).',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Reset',
                    cancelButtonText: 'Batal'
                }).then((res) => {
                    if (res.isConfirmed) {
                        headerMenus = JSON.parse(JSON.stringify(DEFAULT_HEADER_MENUS));
                        renderHeaderMenus();
                    }
                });
            });

            // Footer Add/Remove/Reorder
            $('#btn-add-nav').on('click', function() {
                $('#nav-container').append(`
                    <div class="input-group input-group-sm mb-2 nav-row">
                        <div class="input-group-prepend">
                            <button type="button" class="btn btn-outline-secondary btn-move-up" title="Naik"><i class="fas fa-arrow-up"></i></button>
                            <button type="button" class="btn btn-outline-secondary btn-move-down" title="Turun"><i class="fas fa-arrow-down"></i></button>
                        </div>
                        <input type="text" name="nav_title[]" class="form-control" placeholder="Judul Link (misal: Beranda)">
                        <input type="text" name="nav_url[]" class="form-control" list="quickLinksList" placeholder="URL (misal: /profil)">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-danger btn-remove-nav" title="Hapus"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                `);
            });

            $('#btn-add-link').on('click', function() {
                $('#link-container').append(`
                    <div class="input-group input-group-sm mb-2 link-row">
                        <div class="input-group-prepend">
                            <button type="button" class="btn btn-outline-secondary btn-move-up" title="Naik"><i class="fas fa-arrow-up"></i></button>
                            <button type="button" class="btn btn-outline-secondary btn-move-down" title="Turun"><i class="fas fa-arrow-down"></i></button>
                        </div>
                        <input type="text" name="link_title[]" class="form-control" placeholder="Judul Link (misal: Kemdikbud)">
                        <input type="text" name="link_url[]" class="form-control" placeholder="URL (misal: https://...)">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-danger btn-remove-link" title="Hapus"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                `);
            });

            $(document).on('click', '.btn-remove-nav', function() {
                if ($('.nav-row').length > 1) {
                    $(this).closest('.nav-row').remove();
                } else {
                    Swal.fire({ icon: 'warning', title: 'Oops...', text: 'Harus ada minimal 1 link navigasi!' });
                }
            });

            $(document).on('click', '.btn-remove-link', function() {
                if ($('.link-row').length > 1) {
                    $(this).closest('.link-row').remove();
                } else {
                    Swal.fire({ icon: 'warning', title: 'Oops...', text: 'Harus ada minimal 1 link terkait!' });
                }
            });

            $(document).on('click', '.btn-move-up', function() {
                const $row = $(this).closest('.input-group');
                $row.prev('.input-group').before($row);
            });

            $(document).on('click', '.btn-move-down', function() {
                const $row = $(this).closest('.input-group');
                $row.next('.input-group').after($row);
            });

            // Remember active tab
            const savedTab = sessionStorage.getItem('admin_nav_active_tab');
            if (savedTab && $('#navTabs a[href="' + savedTab + '"]').length) {
                $('#navTabs a[href="' + savedTab + '"]').tab('show');
            }
            $('#navTabs a[data-toggle="pill"]').on('shown.bs.tab', function (e) {
                sessionStorage.setItem('admin_nav_active_tab', $(e.target).attr('href'));
            });

            // Ensure latest JSON is written on submit
            $('#navigationForm').on('submit', function () {
                syncHiddenJson();
            });

            renderHeaderMenus();
        });
    </script>
@stop
