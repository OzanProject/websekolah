@extends('adminlte::page')

@section('title', 'Pengaturan Umum')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 0.75rem;">
        <div>
            <h1 class="m-0 font-weight-bold">Pengaturan Umum Website</h1>
            <small class="text-muted">Kelola identitas sekolah, logo, hero slider beranda, SEO, dan integrasi editor.</small>
        </div>
        <div class="d-flex align-items-center" style="gap: 0.5rem;">
            <a href="{{ url('/') }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-external-link-alt mr-1"></i> Lihat Website
            </a>
            <button type="submit" form="generalSettingsForm" class="btn btn-primary btn-sm px-3 shadow-sm" id="btnTopSave">
                <i class="fas fa-save mr-1"></i> Simpan Perubahan
            </button>
        </div>
    </div>
@stop

@section('content')
@php
    $resolveImg = function (?string $path): ?string {
        if (empty($path)) {
            return null;
        }
        return filter_var($path, FILTER_VALIDATE_URL) ? $path : Storage::url($path);
    };

    $logoUrl = $resolveImg($profile->school_logo);
    $ppdbSlugExample = '/' . ltrim($profile->ppdb_slug ?: 'pendaftaran', '/');

    $slides = old('slides');
    if (!is_array($slides)) {
        $slides = is_array($profile->hero_slides) && count($profile->hero_slides) > 0
            ? $profile->hero_slides
            : [['image' => '', 'tag' => '', 'title' => '', 'desc' => '']];
    }

    $activeTab = session('active_tab', 'tab-identity');
    if ($errors->hasAny(['hero_btn1_text', 'hero_btn1_url', 'hero_btn2_text', 'hero_btn2_url', 'slides', 'slides.*'])) {
        $activeTab = 'tab-hero';
    } elseif ($errors->hasAny(['google_site_verification', 'google_analytics', 'google_tag_manager'])) {
        $activeTab = 'tab-seo';
    } elseif ($errors->has('tinymce_api_key')) {
        $activeTab = 'tab-editor';
    }
@endphp

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
        <h6 class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i> Mohon periksa kembali isian berikut:</h6>
        <ul class="mb-0 pl-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form id="generalSettingsForm" action="{{ route('admin.settings.general.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <input type="hidden" name="active_tab" id="activeTabInput" value="{{ $activeTab }}">

    <div class="card card-primary card-outline card-outline-tabs shadow-sm">
        <div class="card-header p-0 border-bottom-0">
            <ul class="nav nav-tabs" id="generalSettingsTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'tab-identity' ? 'active' : '' }}" id="nav-identity" data-toggle="pill" href="#tab-identity" role="tab">
                        <i class="fas fa-school mr-1"></i> Identitas &amp; Logo
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'tab-hero' ? 'active' : '' }}" id="nav-hero" data-toggle="pill" href="#tab-hero" role="tab">
                        <i class="fas fa-images mr-1"></i> Hero Slider &amp; Tombol
                        <span class="badge badge-light border ml-1" id="slideCountBadge">{{ count($slides) }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'tab-seo' ? 'active' : '' }}" id="nav-seo" data-toggle="pill" href="#tab-seo" role="tab">
                        <i class="fas fa-chart-line mr-1"></i> SEO &amp; Analytics
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'tab-editor' ? 'active' : '' }}" id="nav-editor" data-toggle="pill" href="#tab-editor" role="tab">
                        <i class="fas fa-sliders-h mr-1"></i> Editor &amp; Integrasi
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body">
            <div class="tab-content" id="generalSettingsTabContent">

                {{-- TAB 1: IDENTITAS & LOGO --}}
                <div class="tab-pane fade {{ $activeTab === 'tab-identity' ? 'show active' : '' }}" id="tab-identity" role="tabpanel">
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="form-group">
                                <label for="school_name">Nama Sekolah</label>
                                <input type="text" class="form-control @error('school_name') is-invalid @enderror" id="school_name" name="school_name" value="{{ old('school_name', $profile->school_name) }}" placeholder="Contoh: SMP Negeri 4 Kadupandak">
                                @error('school_name')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                                <small class="text-muted">Tampil di Navbar, Footer, dan judul tab browser (SEO).</small>
                            </div>

                            <div class="form-group">
                                <label for="school_tagline">Tagline / Slogan</label>
                                <input type="text" class="form-control @error('school_tagline') is-invalid @enderror" id="school_tagline" name="school_tagline" value="{{ old('school_tagline', $profile->school_tagline) }}" placeholder="Contoh: Berkarakter, Berprestasi, Berakhlak Mulia">
                                @error('school_tagline')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                                <small class="text-muted">Ditampilkan di bawah nama sekolah pada header &amp; footer.</small>
                            </div>

                            <div class="form-group">
                                <label for="school_description">Deskripsi Singkat Sekolah (Footer &amp; SEO)</label>
                                <textarea class="form-control @error('school_description') is-invalid @enderror" id="school_description" name="school_description" rows="3" placeholder="Deskripsi singkat mengenai sekolah...">{{ old('school_description', $profile->school_description) }}</textarea>
                                @error('school_description')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="school_npsn">NPSN</label>
                                        <input type="text" class="form-control @error('school_npsn') is-invalid @enderror" id="school_npsn" name="school_npsn" value="{{ old('school_npsn', $profile->school_npsn) }}" placeholder="20227453">
                                        @error('school_npsn')
                                            <span class="invalid-feedback">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="school_nss">NSS</label>
                                        <input type="text" class="form-control @error('school_nss') is-invalid @enderror" id="school_nss" name="school_nss" value="{{ old('school_nss', $profile->school_nss) }}" placeholder="201020220018">
                                        @error('school_nss')
                                            <span class="invalid-feedback">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="school_accreditation">Akreditasi</label>
                                        <input type="text" class="form-control @error('school_accreditation') is-invalid @enderror" id="school_accreditation" name="school_accreditation" value="{{ old('school_accreditation', $profile->school_accreditation) }}" placeholder="Contoh: A / B">
                                        @error('school_accreditation')
                                            <span class="invalid-feedback">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="card bg-light border shadow-none h-100 mb-0">
                                <div class="card-body d-flex flex-column justify-content-between">
                                    <div>
                                        <h6 class="font-weight-bold mb-3"><i class="fas fa-image mr-1 text-primary"></i> Logo Sekolah</h6>
                                        <div class="logo-preview-box d-flex align-items-center justify-content-center rounded border bg-white mb-3 p-3" style="min-height: 160px;">
                                            <img id="logoPreviewImg"
                                                 src="{{ $logoUrl ?? '' }}"
                                                 alt="Preview Logo"
                                                 class="{{ $logoUrl ? '' : 'd-none' }}"
                                                 style="max-height: 120px; max-width: 100%; object-fit: contain;">
                                            <div id="logoPlaceholder" class="text-center text-muted {{ $logoUrl ? 'd-none' : '' }}">
                                                <i class="fas fa-school fa-3x mb-2 opacity-50"></i>
                                                <div class="small">Belum ada logo</div>
                                            </div>
                                        </div>

                                        <div class="custom-file mb-2">
                                            <input type="file" class="custom-file-input @error('school_logo') is-invalid @enderror" id="school_logo" name="school_logo" accept="image/jpeg,image/png,image/gif,image/webp">
                                            <label class="custom-file-label text-truncate" for="school_logo">Pilih file logo...</label>
                                        </div>
                                        @error('school_logo')
                                            <div class="text-danger small mb-2">{{ $message }}</div>
                                        @enderror
                                        <small class="text-muted d-block mb-3">
                                            Format: PNG (disarankan transparan), JPG, WEBP. Maks 10 MB — gambar otomatis dikompresi &amp; dikonversi ke WebP.
                                        </small>

                                        @if($logoUrl)
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="remove_school_logo" name="remove_school_logo" value="1">
                                                <label class="custom-control-label small text-danger" for="remove_school_logo">Hapus logo saat ini</label>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="alert alert-light border small text-muted mb-0 mt-3">
                                        <i class="fas fa-info-circle text-info mr-1"></i>
                                        Logo juga digunakan otomatis sebagai <strong>favicon</strong> tab browser dan <strong>OG Image</strong> saat link dibagikan.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: HERO SLIDER & TOMBOL --}}
                <div class="tab-pane fade {{ $activeTab === 'tab-hero' ? 'show active' : '' }}" id="tab-hero" role="tabpanel">
                    <div class="card border shadow-none mb-4">
                        <div class="card-header bg-light py-2">
                            <h6 class="m-0 font-weight-bold"><i class="fas fa-mouse-pointer mr-1 text-primary"></i> Tombol Utama (CTA) di Banner Beranda</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="p-3 rounded bg-light border h-100">
                                        <span class="badge badge-warning mb-2">Tombol 1 (Utama / Kiri)</span>
                                        <div class="form-group">
                                            <label class="small font-weight-bold">Teks Tombol 1</label>
                                            <input type="text" class="form-control form-control-sm @error('hero_btn1_text') is-invalid @enderror" name="hero_btn1_text" value="{{ old('hero_btn1_text', $profile->hero_btn1_text) }}" placeholder="Contoh: Daftar PPDB Online">
                                            @error('hero_btn1_text')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="form-group mb-0">
                                            <label class="small font-weight-bold">URL Tujuan Tombol 1</label>
                                            <input type="text" class="form-control form-control-sm @error('hero_btn1_url') is-invalid @enderror" name="hero_btn1_url" value="{{ old('hero_btn1_url', $profile->hero_btn1_url) }}" placeholder="Contoh: {{ $ppdbSlugExample }}">
                                            @error('hero_btn1_url')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mt-3 mt-md-0">
                                    <div class="p-3 rounded bg-light border h-100">
                                        <span class="badge badge-secondary mb-2">Tombol 2 (Sekunder / Kanan)</span>
                                        <div class="form-group">
                                            <label class="small font-weight-bold">Teks Tombol 2</label>
                                            <input type="text" class="form-control form-control-sm @error('hero_btn2_text') is-invalid @enderror" name="hero_btn2_text" value="{{ old('hero_btn2_text', $profile->hero_btn2_text) }}" placeholder="Contoh: Profil Sekolah">
                                            @error('hero_btn2_text')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="form-group mb-0">
                                            <label class="small font-weight-bold">URL Tujuan Tombol 2</label>
                                            <input type="text" class="form-control form-control-sm @error('hero_btn2_url') is-invalid @enderror" name="hero_btn2_url" value="{{ old('hero_btn2_url', $profile->hero_btn2_url) }}" placeholder="Contoh: /profil atau #about">
                                            @error('hero_btn2_url')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <small class="text-muted d-block mt-2">
                                Gunakan path internal seperti <code>{{ $ppdbSlugExample }}</code>, <code>/profil</code>, anchor <code>#about</code>, atau URL <code>https://...</code>.
                            </small>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 0.5rem;">
                        <div>
                            <h6 class="font-weight-bold m-0"><i class="fas fa-layer-group mr-1 text-primary"></i> Daftar Slide Hero Banner</h6>
                            <small class="text-muted">Disarankan gambar landscape (rasio 16:9, minimal 1280px). Maksimal 10 slide.</small>
                        </div>
                        <button type="button" class="btn btn-success btn-sm shadow-sm" id="btn-add-slide">
                            <i class="fas fa-plus mr-1"></i> Tambah Slide
                        </button>
                    </div>

                    <div id="slides-container">
                        @foreach($slides as $index => $slide)
                            @php
                                $rawSlideImg = $slide['old_image'] ?? ($slide['image'] ?? '');
                                $slideImgUrl = is_string($rawSlideImg) ? $resolveImg($rawSlideImg) : null;
                            @endphp
                            <div class="slide-item card border shadow-none mb-3">
                                <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                                    <span class="font-weight-bold text-dark">
                                        <span class="badge badge-primary mr-1 slide-number">{{ $index + 1 }}</span>
                                        Slide Hero
                                    </span>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary btn-move-up" title="Geser ke atas">
                                            <i class="fas fa-arrow-up"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary btn-move-down" title="Geser ke bawah">
                                            <i class="fas fa-arrow-down"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-remove-slide" title="Hapus slide">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4 mb-3 mb-md-0">
                                            <label class="small font-weight-bold">Gambar Slide</label>
                                            <input type="hidden" class="slide-old-image" name="slides[{{ $index }}][old_image]" value="{{ is_string($rawSlideImg) ? $rawSlideImg : '' }}">
                                            <div class="slide-preview-box rounded border bg-light d-flex align-items-center justify-content-center overflow-hidden mb-2" style="height: 145px;">
                                                <img src="{{ $slideImgUrl ?? '' }}"
                                                     alt="Preview Slide"
                                                     class="slide-preview-img w-100 h-100 {{ $slideImgUrl ? '' : 'd-none' }}"
                                                     style="object-fit: cover;">
                                                <div class="slide-preview-placeholder text-center text-muted {{ $slideImgUrl ? 'd-none' : '' }}">
                                                    <i class="fas fa-image fa-2x mb-1 opacity-50"></i>
                                                    <div class="small">Belum ada gambar</div>
                                                </div>
                                            </div>
                                            <div class="custom-file">
                                                <input type="file" class="custom-file-input slide-image" name="slides[{{ $index }}][image]" accept="image/jpeg,image/png,image/gif,image/webp">
                                                <label class="custom-file-label text-truncate small">Pilih gambar...</label>
                                            </div>
                                            <small class="text-muted d-block mt-1">JPG/PNG/WEBP, maks 10 MB.</small>
                                        </div>
                                        <div class="col-md-8">
                                            <div class="row">
                                                <div class="col-md-5">
                                                    <div class="form-group">
                                                        <label class="small font-weight-bold">Tag / Badge Kecil</label>
                                                        <input type="text" class="form-control form-control-sm slide-tag" name="slides[{{ $index }}][tag]" value="{{ $slide['tag'] ?? '' }}" placeholder="Contoh: Selamat Datang">
                                                    </div>
                                                </div>
                                                <div class="col-md-7">
                                                    <div class="form-group">
                                                        <label class="small font-weight-bold">Judul Utama (Heading)</label>
                                                        <input type="text" class="form-control form-control-sm slide-title" name="slides[{{ $index }}][title]" value="{{ $slide['title'] ?? '' }}" placeholder="Contoh: Sekolah Berkarakter & Berprestasi">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group mb-0">
                                                <label class="small font-weight-bold">Deskripsi Singkat</label>
                                                <textarea class="form-control form-control-sm slide-desc" name="slides[{{ $index }}][desc]" rows="3" placeholder="Tuliskan deskripsi singkat slide...">{{ $slide['desc'] ?? '' }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- TAB 3: SEO & ANALYTICS --}}
                <div class="tab-pane fade {{ $activeTab === 'tab-seo' ? 'show active' : '' }}" id="tab-seo" role="tabpanel">
                    <div class="alert alert-warning border-0 shadow-none small mb-4">
                        <i class="fas fa-shield-alt mr-1"></i>
                        <strong>Perhatian:</strong> Kode di bawah ini disisipkan langsung ke dalam tag <code>&lt;head&gt;</code> website publik. Pastikan hanya menempelkan kode resmi dari Google Search Console, Google Analytics (GA4), atau Google Tag Manager.
                    </div>

                    <div class="form-group">
                        <label for="google_site_verification">Google Site Verification (Meta Tag HTML)</label>
                        <input type="text" class="form-control font-monospace @error('google_site_verification') is-invalid @enderror" id="google_site_verification" name="google_site_verification" value="{{ old('google_site_verification', $profile->google_site_verification) }}" placeholder='<meta name="google-site-verification" content="..." />'>
                        @error('google_site_verification')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                        <small class="text-success"><i class="fas fa-check-circle"></i> Disarankan untuk verifikasi Google Search Console. Tidak memengaruhi skor PageSpeed.</small>
                    </div>

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="google_analytics">Script Google Analytics (GA4)</label>
                                <textarea class="form-control font-monospace small @error('google_analytics') is-invalid @enderror" id="google_analytics" name="google_analytics" rows="6" placeholder="<script async src='https://www.googletagmanager.com/gtag/js?id=G-XXXX'></script>...">{{ old('google_analytics', $profile->google_analytics) }}</textarea>
                                @error('google_analytics')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                                <small class="text-muted">Opsional. Script pihak ketiga dapat sedikit menurunkan skor PageSpeed mobile.</small>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="google_tag_manager">Script Google Tag Manager (GTM)</label>
                                <textarea class="form-control font-monospace small @error('google_tag_manager') is-invalid @enderror" id="google_tag_manager" name="google_tag_manager" rows="6" placeholder="<script>(function(w,d,s,l,i){...})</script>">{{ old('google_tag_manager', $profile->google_tag_manager) }}</textarea>
                                @error('google_tag_manager')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                                <small class="text-muted">Opsional. Jika sudah memakai GTM untuk GA4, tidak perlu mengisi kolom Analytics di sebelah.</small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 4: EDITOR & INTEGRASI --}}
                <div class="tab-pane fade {{ $activeTab === 'tab-editor' ? 'show active' : '' }}" id="tab-editor" role="tabpanel">
                    <div class="row">
                        <div class="col-lg-7">
                            <div class="form-group">
                                <label for="tinymce_api_key" class="d-flex justify-content-between align-items-center">
                                    <span>TinyMCE Cloud API Key</span>
                                    @if(!empty($profile->tinymce_api_key))
                                        <span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i> Terpasang</span>
                                    @else
                                        <span class="badge badge-secondary">Mode Default</span>
                                    @endif
                                </label>
                                <input type="text" class="form-control font-monospace @error('tinymce_api_key') is-invalid @enderror" id="tinymce_api_key" name="tinymce_api_key" value="{{ old('tinymce_api_key', $profile->tinymce_api_key) }}" placeholder="Contoh: a1b2c3d4e5f6g7h8i9j0k...">
                                @error('tinymce_api_key')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                                <small class="text-muted d-block mt-1">
                                    Digunakan pada editor berita, sambutan kepala sekolah, dan halaman kustom. Daftar gratis di <a href="https://www.tiny.cloud/" target="_blank" rel="noopener">tiny.cloud</a> lalu tambahkan domain sekolah Anda agar notifikasi domain tidak muncul.
                                </small>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="card bg-light border shadow-none mb-0">
                                <div class="card-body small">
                                    <h6 class="font-weight-bold mb-2"><i class="fas fa-lightbulb text-warning mr-1"></i> Catatan Integrasi</h6>
                                    <ul class="pl-3 mb-0 text-muted">
                                        <li class="mb-1">Setelah mendaftarkan API Key di tiny.cloud, pastikan domain <code>{{ request()->getHost() }}</code> dimasukkan ke daftar <em>Approved Domains</em>.</li>
                                        <li>Biarkan kosong jika ingin memakai mode standar tanpa API Key.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <span class="text-muted small"><i class="fas fa-check-double mr-1 text-primary"></i> Semua tab tersimpan dalam satu kali klik.</span>
            <button type="submit" class="btn btn-primary px-4 shadow-sm" id="btnBottomSave">
                <i class="fas fa-save mr-1"></i> Simpan Pengaturan
            </button>
        </div>
    </div>
</form>

<template id="slideTemplate">
    <div class="slide-item card border shadow-none mb-3">
        <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
            <span class="font-weight-bold text-dark">
                <span class="badge badge-primary mr-1 slide-number"></span>
                Slide Hero
            </span>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary btn-move-up" title="Geser ke atas">
                    <i class="fas fa-arrow-up"></i>
                </button>
                <button type="button" class="btn btn-outline-secondary btn-move-down" title="Geser ke bawah">
                    <i class="fas fa-arrow-down"></i>
                </button>
                <button type="button" class="btn btn-outline-danger btn-remove-slide" title="Hapus slide">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3 mb-md-0">
                    <label class="small font-weight-bold">Gambar Slide</label>
                    <input type="hidden" class="slide-old-image" value="">
                    <div class="slide-preview-box rounded border bg-light d-flex align-items-center justify-content-center overflow-hidden mb-2" style="height: 145px;">
                        <img src="" alt="Preview Slide" class="slide-preview-img w-100 h-100 d-none" style="object-fit: cover;">
                        <div class="slide-preview-placeholder text-center text-muted">
                            <i class="fas fa-image fa-2x mb-1 opacity-50"></i>
                            <div class="small">Belum ada gambar</div>
                        </div>
                    </div>
                    <div class="custom-file">
                        <input type="file" class="custom-file-input slide-image" accept="image/jpeg,image/png,image/gif,image/webp">
                        <label class="custom-file-label text-truncate small">Pilih gambar...</label>
                    </div>
                    <small class="text-muted d-block mt-1">JPG/PNG/WEBP, maks 10 MB.</small>
                </div>
                <div class="col-md-8">
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label class="small font-weight-bold">Tag / Badge Kecil</label>
                                <input type="text" class="form-control form-control-sm slide-tag" placeholder="Contoh: Selamat Datang">
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="form-group">
                                <label class="small font-weight-bold">Judul Utama (Heading)</label>
                                <input type="text" class="form-control form-control-sm slide-title" placeholder="Contoh: Sekolah Berkarakter & Berprestasi">
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="small font-weight-bold">Deskripsi Singkat</label>
                        <textarea class="form-control form-control-sm slide-desc" rows="3" placeholder="Tuliskan deskripsi singkat slide..."></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
@stop

@section('css')
<style>
    .font-monospace {
        font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
    }
    .card-header::after {
        display: none;
    }
    .slide-item .card-header {
        border-bottom: 1px solid #e9ecef;
    }
</style>
@stop

@section('js')
<script>
$(function () {
    const MAX_SLIDES = 10;

    // Remember active tab on submit
    $('#generalSettingsTabs a[data-toggle="pill"]').on('shown.bs.tab', function (e) {
        const targetId = $(e.target).attr('href').replace('#', '');
        $('#activeTabInput').val(targetId);
    });

    // Compress image client-side before upload to prevent PostTooLargeException
    function compressImageFile(file, maxWidth, quality, preserveTransparency) {
        return new Promise((resolve) => {
            if (!file || !file.type.startsWith('image/') || file.type === 'image/gif') {
                return resolve(file);
            }
            const reader = new FileReader();
            reader.onload = function (ev) {
                const img = new Image();
                img.onload = function () {
                    let width = img.width;
                    let height = img.height;
                    if (width <= maxWidth && file.size <= 1.5 * 1024 * 1024) {
                        return resolve(file);
                    }
                    if (width > maxWidth) {
                        height = Math.round((height * maxWidth) / width);
                        width = maxWidth;
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, width, height);

                    const mimeType = preserveTransparency && file.type === 'image/png' ? 'image/png' : 'image/webp';
                    const ext = mimeType === 'image/png' ? '.png' : '.webp';

                    canvas.toBlob(function (blob) {
                        if (!blob || blob.size >= file.size) {
                            return resolve(file);
                        }
                        const baseName = file.name.replace(/\.[^/.]+$/, '');
                        resolve(new File([blob], baseName + ext, { type: mimeType }));
                    }, mimeType, quality);
                };
                img.onerror = () => resolve(file);
                img.src = ev.target.result;
            };
            reader.onerror = () => resolve(file);
            reader.readAsDataURL(file);
        });
    }

    // Logo preview + compression
    $('#school_logo').on('change', async function () {
        const input = this;
        const file = input.files && input.files[0];
        if (!file) return;

        const compressed = await compressImageFile(file, 1024, 0.88, true);
        if (compressed !== file && typeof DataTransfer !== 'undefined') {
            const dt = new DataTransfer();
            dt.items.add(compressed);
            input.files = dt.files;
        }

        $(input).next('.custom-file-label').text(compressed.name);
        $('#remove_school_logo').prop('checked', false);

        const reader = new FileReader();
        reader.onload = function (e) {
            $('#logoPreviewImg').attr('src', e.target.result).removeClass('d-none');
            $('#logoPlaceholder').addClass('d-none');
        };
        reader.readAsDataURL(compressed);
    });

    // Slide preview + compression
    $(document).on('change', '.slide-image', async function () {
        const input = this;
        const file = input.files && input.files[0];
        if (!file) return;

        const compressed = await compressImageFile(file, 1920, 0.82, false);
        if (compressed !== file && typeof DataTransfer !== 'undefined') {
            const dt = new DataTransfer();
            dt.items.add(compressed);
            input.files = dt.files;
        }

        $(input).next('.custom-file-label').text(compressed.name);
        const $slide = $(input).closest('.slide-item');
        const reader = new FileReader();
        reader.onload = function (e) {
            $slide.find('.slide-preview-img').attr('src', e.target.result).removeClass('d-none');
            $slide.find('.slide-preview-placeholder').addClass('d-none');
        };
        reader.readAsDataURL(compressed);
    });

    function reindexSlides() {
        const $items = $('#slides-container .slide-item');
        $items.each(function (idx) {
            $(this).find('.slide-number').text(idx + 1);
            $(this).find('.slide-tag').attr('name', `slides[${idx}][tag]`);
            $(this).find('.slide-title').attr('name', `slides[${idx}][title]`);
            $(this).find('.slide-desc').attr('name', `slides[${idx}][desc]`);
            $(this).find('.slide-image').attr('name', `slides[${idx}][image]`);
            $(this).find('.slide-old-image').attr('name', `slides[${idx}][old_image]`);
            $(this).find('.btn-move-up').prop('disabled', idx === 0);
            $(this).find('.btn-move-down').prop('disabled', idx === $items.length - 1);
            $(this).find('.btn-remove-slide').prop('disabled', $items.length <= 1);
        });
        $('#slideCountBadge').text($items.length);
        $('#btn-add-slide').prop('disabled', $items.length >= MAX_SLIDES);
    }

    $('#btn-add-slide').on('click', function () {
        if ($('#slides-container .slide-item').length >= MAX_SLIDES) return;
        const html = $('#slideTemplate').html();
        $('#slides-container').append(html);
        reindexSlides();
    });

    $(document).on('click', '.btn-remove-slide', function () {
        if ($('#slides-container .slide-item').length <= 1) return;
        $(this).closest('.slide-item').remove();
        reindexSlides();
    });

    $(document).on('click', '.btn-move-up', function () {
        const $item = $(this).closest('.slide-item');
        const $prev = $item.prev('.slide-item');
        if ($prev.length) {
            $item.insertBefore($prev);
            reindexSlides();
        }
    });

    $(document).on('click', '.btn-move-down', function () {
        const $item = $(this).closest('.slide-item');
        const $next = $item.next('.slide-item');
        if ($next.length) {
            $item.insertAfter($next);
            reindexSlides();
        }
    });

    reindexSlides();
});
</script>
@stop
