@php
    $isEdit = isset($news);
    $imagePreviewUrl = ($isEdit && $news->image) ? $news->image_url : null;
    $selectedCategory = old('category_id', $isEdit ? $news->category_id : '');
@endphp

<div class="row">
    <div class="col-md-8">
        <div class="form-group">
            <label for="title_id">Judul Berita <span class="text-danger">*</span></label>
            <input
                type="text"
                name="title[id]"
                class="form-control @error('title.id') is-invalid @enderror"
                id="title_id"
                value="{{ old('title.id', $isEdit ? $news->getTranslation('title', 'id', false) : '') }}"
                placeholder="Masukkan judul berita"
                required
            >
            @error('title.id')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group mb-md-0">
            <label for="content_id">Konten Berita <span class="text-danger">*</span></label>
            <textarea
                name="content[id]"
                class="form-control tinymce @error('content.id') is-invalid @enderror"
                id="content_id"
                rows="12"
                placeholder="Tulis isi berita di sini..."
            >{{ old('content.id', $isEdit ? $news->getTranslation('content', 'id', false) : '') }}</textarea>
            @error('content.id')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label for="date">Tanggal Terbit <span class="text-danger">*</span></label>
            <input
                type="date"
                name="date"
                class="form-control @error('date') is-invalid @enderror"
                id="date"
                value="{{ old('date', $isEdit ? $news->date : now()->format('Y-m-d')) }}"
                required
            >
            @error('date')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="category_id">Kategori (Opsional)</label>
            <select name="category_id" id="category_id" class="form-control @error('category_id') is-invalid @enderror">
                <option value="">-- Tanpa Kategori --</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ (string) $selectedCategory === (string) $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group mb-0">
            <label for="image">Thumbnail Berita (Opsional)</label>
            <div class="mb-3 text-center p-2 bg-light rounded border">
                <img
                    id="news_image_preview"
                    src="{{ $imagePreviewUrl ?: '' }}"
                    alt="Pratinjau Thumbnail Berita"
                    class="img-thumbnail {{ $imagePreviewUrl ? '' : 'd-none' }}"
                    style="max-height: 190px; width: 100%; object-fit: cover;"
                >
                <div id="news_image_placeholder" class="py-4 text-muted {{ $imagePreviewUrl ? 'd-none' : '' }}">
                    <i class="fas fa-image fa-2x mb-2 d-block opacity-50"></i>
                    <small>Belum ada thumbnail dipilih</small>
                </div>
                <div id="news_image_info" class="small text-muted mt-2">
                    {{ $imagePreviewUrl ? 'Thumbnail aktif saat ini' : '' }}
                </div>
            </div>
            <div class="custom-file">
                <input
                    type="file"
                    name="image"
                    id="image"
                    class="custom-file-input @error('image') is-invalid @enderror"
                    accept="image/*"
                >
                <label class="custom-file-label" for="image" data-browse="Pilih Foto">Pilih file gambar...</label>
            </div>
            <small class="form-text text-muted">
                {{ $isEdit ? 'Abaikan jika tidak ingin mengganti thumbnail. ' : '' }}Format: JPG, JPEG, PNG, GIF, WEBP. Maks 10MB (otomatis dikompres di browser &amp; dikonversi ke WebP).
            </small>
            @error('image')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>

@push('js')
<script>
    $(document).ready(function () {
        // 1. Live Preview + Kompresi Otomatis Thumbnail di Browser
        $('#image').on('change', function () {
            const input = this;
            const file = input.files && input.files[0];
            if (!file || !file.type.startsWith('image/')) return;

            $(input).next('.custom-file-label').text(file.name);
            const originalKB = (file.size / 1024).toFixed(0);
            $('#news_image_info').text('Memproses pratinjau (' + originalKB + ' KB)...');

            const previewUrl = URL.createObjectURL(file);
            $('#news_image_preview').attr('src', previewUrl).removeClass('d-none');
            $('#news_image_placeholder').addClass('d-none');

            if (file.size > 1024 * 1024 && file.type !== 'image/gif') {
                const img = new Image();
                img.onload = function () {
                    const maxDim = 1600;
                    let w = img.naturalWidth;
                    let h = img.naturalHeight;
                    if (w > maxDim || h > maxDim) {
                        if (w >= h) { h = Math.round((h * maxDim) / w); w = maxDim; }
                        else { w = Math.round((w * maxDim) / h); h = maxDim; }
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                    canvas.toBlob(function (blob) {
                        URL.revokeObjectURL(previewUrl);
                        if (blob && blob.size < file.size && typeof DataTransfer !== 'undefined') {
                            const baseName = file.name.replace(/\.[^/.]+$/, '');
                            const compressed = new File([blob], baseName + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
                            const dt = new DataTransfer();
                            dt.items.add(compressed);
                            input.files = dt.files;
                            $('#news_image_info').html('<span class="text-success"><i class="fas fa-check-circle"></i> Dikompres otomatis: ' + originalKB + ' KB &rarr; ' + (compressed.size / 1024).toFixed(0) + ' KB</span>');
                        } else {
                            $('#news_image_info').text('Siap diunggah (' + originalKB + ' KB)');
                        }
                    }, 'image/jpeg', 0.85);
                };
                img.src = previewUrl;
            } else {
                $('#news_image_info').text('Siap diunggah (' + originalKB + ' KB)');
            }
        });

        // 2. TinyMCE dengan konfigurasi aman
        tinymce.init({
            selector: '.tinymce',
            plugins: 'advlist autolink lists link image charmap preview anchor pagebreak code media table',
            toolbar_mode: 'floating',
            toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | code media table',
            height: 420,
            images_upload_handler: function (blobInfo) {
                return new Promise(function (resolve, reject) {
                    var xhr = new XMLHttpRequest();
                    xhr.withCredentials = false;
                    xhr.open('POST', '{{ route("admin.upload.tinymce") }}');
                    xhr.setRequestHeader('X-CSRF-Token', '{{ csrf_token() }}');
                    xhr.onload = function () {
                        if (xhr.status === 403 || xhr.status === 419) {
                            reject({ message: 'HTTP Error: ' + xhr.status, remove: true });
                            return;
                        }
                        if (xhr.status < 200 || xhr.status >= 300) {
                            reject('HTTP Error: ' + xhr.status);
                            return;
                        }
                        var json = JSON.parse(xhr.responseText);
                        if (!json || typeof json.location !== 'string') {
                            reject('Invalid JSON: ' + xhr.responseText);
                            return;
                        }
                        resolve(json.location);
                    };
                    xhr.onerror = function () {
                        reject('Image upload failed due to XHR error. Code: ' + xhr.status);
                    };
                    var formData = new FormData();
                    formData.append('file', blobInfo.blob(), blobInfo.filename());
                    xhr.send(formData);
                });
            },
            automatic_uploads: true,
            file_picker_types: 'image media file',
            file_picker_callback: function (cb, value, meta) {
                var input = document.createElement('input');
                input.setAttribute('type', 'file');
                if (meta.filetype === 'image') {
                    input.setAttribute('accept', 'image/*');
                } else if (meta.filetype === 'media') {
                    input.setAttribute('accept', 'video/*,audio/*');
                } else {
                    input.setAttribute('accept', '*/*');
                }
                input.onchange = function () {
                    var file = this.files[0];
                    var formData = new FormData();
                    formData.append('file', file);
                    formData.append('_token', '{{ csrf_token() }}');
                    fetch('{{ route("admin.upload.tinymce") }}', { method: 'POST', body: formData })
                        .then(response => response.json())
                        .then(data => {
                            if (data.location) {
                                cb(data.location, { title: file.name });
                            } else {
                                Swal.fire('Upload Gagal', data.error || 'Gagal mengunggah file.', 'error');
                            }
                        })
                        .catch(() => Swal.fire('Upload Gagal', 'Terjadi kesalahan jaringan saat mengunggah file.', 'error'));
                };
                input.click();
            },
        });
    });
</script>
@endpush
