@php
    $isEdit = isset($download);
    $currentSlug = old('slug', $isEdit ? $download->slug : '');
@endphp

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
        <h6 class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i> Mohon periksa kembali isian berikut:</h6>
        <ul class="mb-0 pl-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row">
    <div class="col-lg-8">
        <div class="form-group">
            <label for="title">Judul Dokumen <span class="text-danger">*</span></label>
            <input type="text"
                   name="title"
                   id="title"
                   class="form-control @error('title') is-invalid @enderror"
                   value="{{ old('title', $isEdit ? $download->title : '') }}"
                   placeholder="Contoh: Jadwal Pelajaran Semester Ganjil 2026/2027"
                   required>
            @error('title')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="slug">Permalink SEO (URL Halaman Dokumen)</label>
            <div class="input-group">
                <div class="input-group-prepend">
                    <span class="input-group-text">{{ url('unduhan') }}/</span>
                </div>
                <input type="text"
                       name="slug"
                       id="slug"
                       class="form-control @error('slug') is-invalid @enderror"
                       value="{{ $currentSlug }}"
                       placeholder="otomatis-dari-judul"
                       {{ $isEdit ? 'readonly' : '' }}>
                @if($isEdit)
                    <div class="input-group-append">
                        <button type="button" class="btn btn-outline-secondary" id="btnUnlockSlug">
                            <i class="fas fa-lock mr-1"></i> Ubah URL
                        </button>
                    </div>
                @endif
                @error('slug')
                    <span class="invalid-feedback d-block">{{ $message }}</span>
                @enderror
            </div>
            <small class="text-muted">
                @if($isEdit)
                    URL dipertahankan otomatis agar tautan yang sudah terindeks Google tidak rusak.
                @else
                    Setiap dokumen otomatis memiliki halaman detail SEO sendiri di Google.
                @endif
            </small>
        </div>

        <div class="form-group">
            <label for="category">Kategori Dokumen <span class="text-danger">*</span></label>
            <input type="text"
                   name="category"
                   id="category"
                   list="categorySuggestions"
                   class="form-control @error('category') is-invalid @enderror"
                   value="{{ old('category', $isEdit ? $download->category : 'Akademik') }}"
                   placeholder="Pilih atau ketik kategori..."
                   required>
            <datalist id="categorySuggestions">
                @foreach($categories as $cat)
                    <option value="{{ $cat }}">
                @endforeach
            </datalist>
            @error('category')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
            <small class="text-muted">Pilih kategori bawaan atau ketik kategori baru sesuai kebutuhan sekolah.</small>
        </div>

        <div class="form-group mb-0">
            <label for="description">Deskripsi Singkat (SEO Meta Description)</label>
            <textarea name="description"
                      id="description"
                      rows="4"
                      class="form-control @error('description') is-invalid @enderror"
                      placeholder="Jelaskan isi dan kegunaan dokumen ini agar mudah ditemukan di pencarian Google...">{{ old('description', $isEdit ? $download->description : '') }}</textarea>
            @error('description')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-lg-4 mt-4 mt-lg-0">
        <div class="card bg-light border shadow-none mb-3">
            <div class="card-body">
                <h6 class="font-weight-bold mb-3">
                    <i class="fas fa-shield-alt text-success mr-1"></i> Unggah File Aman
                </h6>

                @if($isEdit)
                    @php $meta = $download->badge_meta; @endphp
                    <div class="p-3 bg-white rounded border mb-3">
                        <div class="small text-muted mb-1">File Saat Ini:</div>
                        <div class="d-flex align-items-center" style="gap: 0.6rem;">
                            <i class="{{ $meta['fa_icon'] }} fa-2x"></i>
                            <div style="min-width: 0;">
                                <div class="font-weight-bold text-truncate small" title="{{ $download->original_name }}">{{ $download->original_name }}</div>
                                <div class="text-muted small">{{ strtoupper($download->file_extension) }} &bull; {{ $download->formatted_size }}</div>
                            </div>
                        </div>
                        <a href="{{ route('admin.downloads.file', $download->id) }}" class="btn btn-xs btn-outline-success mt-2">
                            <i class="fas fa-download mr-1"></i> Uji Unduh File
                        </a>
                    </div>
                @endif

                <div class="form-group">
                    <label for="file">
                        {{ $isEdit ? 'Ganti File (Opsional)' : 'Pilih File Dokumen' }}
                        @if(!$isEdit)<span class="text-danger">*</span>@endif
                    </label>
                    <div class="custom-file">
                        <input type="file"
                               name="file"
                               id="file"
                               class="custom-file-input @error('file') is-invalid @enderror"
                               accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.rtf,.odt,.ods,.odp,.zip"
                               {{ $isEdit ? '' : 'required' }}>
                        <label class="custom-file-label text-truncate" for="file">Pilih berkas...</label>
                    </div>
                    @error('file')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    <div id="filePreviewBox" class="mt-2 p-2 bg-white rounded border small d-none"></div>
                </div>

                <div class="small text-muted mb-0">
                    <strong>Format diizinkan:</strong> PDF, Word (DOC/DOCX), Excel (XLS/XLSX/CSV), PowerPoint (PPT/PPTX), TXT, RTF, OpenDocument, ZIP.<br>
                    <strong>Maksimal:</strong> 20 MB.<br>
                    <span class="text-success"><i class="fas fa-lock mr-1"></i> Disimpan di storage privat &amp; dicek keamanan MIME/skrip.</span>
                </div>
            </div>
        </div>

        <div class="card border shadow-none mb-0">
            <div class="card-body">
                <div class="custom-control custom-switch">
                    <input type="checkbox"
                           class="custom-control-input"
                           id="is_active"
                           name="is_active"
                           value="1"
                           {{ old('is_active', $isEdit ? $download->is_active : true) ? 'checked' : '' }}>
                    <label class="custom-control-label font-weight-bold" for="is_active">Publikasikan di Halaman Depan</label>
                </div>
                <small class="text-muted d-block mt-1">Jika dimatikan, dokumen disembunyikan dari publik dan tidak bisa diunduh lewat URL publik.</small>
            </div>
        </div>
    </div>
</div>
