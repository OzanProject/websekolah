@php
    $isEdit = isset($video);
@endphp

<div class="row">
    <div class="col-lg-7">
        <div class="form-group">
            <label for="title_id">Judul Video <span class="text-danger">*</span></label>
            <input type="text"
                   name="title[id]"
                   class="form-control @error('title.id') is-invalid @enderror"
                   id="title_id"
                   value="{{ old('title.id', $isEdit ? $video->getTranslation('title', 'id', false) : '') }}"
                   placeholder="Masukkan judul video profil"
                   required>
            @error('title.id')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="description_id">Deskripsi Singkat</label>
            <textarea name="description[id]"
                      class="form-control @error('description.id') is-invalid @enderror"
                      id="description_id"
                      rows="3"
                      placeholder="Masukkan deskripsi singkat (opsional)">{{ old('description.id', $isEdit ? $video->getTranslation('description', 'id', false) : '') }}</textarea>
            @error('description.id')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="url">URL YouTube <span class="text-danger">*</span></label>
            <input type="url"
                   name="url"
                   class="form-control @error('url') is-invalid @enderror"
                   id="url"
                   placeholder="Contoh: https://www.youtube.com/watch?v=dQw4w9WgXcQ atau https://youtu.be/..."
                   value="{{ old('url', $isEdit ? $video->url : '') }}"
                   required>
            <small class="text-muted">Mendukung tautan youtube.com/watch, youtu.be, youtube.com/shorts, atau embed.</small>
            @error('url')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group mb-0">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ old('is_active', $isEdit ? $video->is_active : false) ? 'checked' : '' }}>
                <label class="custom-control-label" for="is_active">Jadikan Video Aktif (Ditampilkan di halaman depan)</label>
            </div>
            <small class="form-text text-warning"><i class="fas fa-exclamation-triangle mr-1"></i> Jika diaktifkan, video aktif sebelumnya akan otomatis dinonaktifkan.</small>
        </div>
    </div>

    <div class="col-lg-5 mt-4 mt-lg-0">
        <label class="font-weight-bold"><i class="fab fa-youtube text-danger mr-1"></i> Pratinjau Video</label>
        <div class="rounded border bg-dark overflow-hidden position-relative d-flex align-items-center justify-content-center" style="aspect-ratio: 16 / 9; min-height: 210px;">
            <iframe id="youtubePreviewFrame"
                    src=""
                    class="w-100 h-100 d-none"
                    style="border: 0;"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen></iframe>
            <div id="youtubePreviewPlaceholder" class="text-center text-white-50 p-3">
                <i class="fab fa-youtube fa-3x mb-2 opacity-50"></i>
                <div class="small">Tempelkan URL YouTube valid untuk melihat pratinjau.</div>
            </div>
        </div>
    </div>
</div>
