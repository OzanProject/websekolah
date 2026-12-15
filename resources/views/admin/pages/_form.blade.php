@php
    $isEdit = isset($page);
    $currentSlug = old('slug', $isEdit ? $page->slug : '');
@endphp

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
        <ul class="mb-0 pl-3 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="form-group">
    <label for="title">Judul Halaman <span class="text-danger">*</span></label>
    <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $isEdit ? $page->title : '') }}" required placeholder="Contoh: Sejarah Sekolah">
    @error('title')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="slug">Permalink / URL Halaman</label>
    <div class="input-group">
        <div class="input-group-prepend">
            <span class="input-group-text">{{ url('halaman') }}/</span>
        </div>
        <input type="text"
               name="slug"
               id="slug"
               class="form-control @error('slug') is-invalid @enderror"
               value="{{ $currentSlug }}"
               placeholder="otomatis-dari-judul"
               {{ $isEdit ? 'readonly' : '' }}>
        <div class="input-group-append">
            @if($isEdit)
                <button type="button" class="btn btn-outline-secondary" id="btnUnlockSlug" title="Ubah URL secara manual">
                    <i class="fas fa-lock mr-1"></i> Ubah URL
                </button>
                <a href="{{ url('halaman/' . $page->slug) }}" id="slug-link" target="_blank" rel="noopener" class="btn btn-outline-info">
                    <i class="fas fa-external-link-alt mr-1"></i> Buka
                </a>
            @endif
        </div>
        @error('slug')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <small class="text-muted">
        @if($isEdit)
            URL dipertahankan otomatis saat judul diubah agar tautan menu &amp; SEO tidak rusak. Klik <strong>Ubah URL</strong> jika memang ingin menggantinya.
        @else
            Dibuat otomatis dari judul halaman. Anda juga dapat menyesuaikannya (huruf kecil, angka, dan tanda strip).
        @endif
    </small>
</div>

<div class="form-group">
    <label for="content">Isi Konten (Teks, Gambar, Tabel)</label>
    <textarea name="content" id="content" class="form-control @error('content') is-invalid @enderror" rows="12">{{ old('content', $isEdit ? $page->content : '') }}</textarea>
    @error('content')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>

<div class="form-group mb-0">
    <div class="custom-control custom-switch">
        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ old('is_active', $isEdit ? $page->is_active : true) ? 'checked' : '' }}>
        <label class="custom-control-label" for="is_active">Aktifkan Halaman Ini (Tampil untuk publik)</label>
    </div>
</div>
