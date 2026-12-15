@php
    $isEdit = isset($extracurricular);
    $selectedIcon = old('icon', $currentIcon ?? ($extracurricular->icon ?? ''));
    $imagePreviewUrl = ($isEdit && $extracurricular->image_path)
        ? (filter_var($extracurricular->image_path, FILTER_VALIDATE_URL) ? $extracurricular->image_path : Storage::url($extracurricular->image_path))
        : null;

    $iconSvgs = [];
    foreach ($iconOptions as $slug => $label) {
        try {
            $iconSvgs[$slug] = \Illuminate\Support\Facades\Blade::render(
                '<x-dynamic-component :component="$comp" style="width:22px;height:22px;" />',
                ['comp' => \App\Support\IconHelper::lucide($slug, 'activity')]
            );
        } catch (\Throwable $e) {
            $iconSvgs[$slug] = '<i class="fas fa-running"></i>';
        }
    }
@endphp

<div class="row">
    <div class="col-md-8">
        <div class="form-group">
            <label for="name_id">Nama Ekstrakurikuler <span class="text-danger">*</span></label>
            <input
                type="text"
                name="name[id]"
                class="form-control @error('name.id') is-invalid @enderror"
                id="name_id"
                value="{{ old('name.id', $isEdit ? $extracurricular->getTranslation('name', 'id', false) : '') }}"
                placeholder="Masukkan nama ekskul (misal: Pramuka, Futsal, Paskibra)"
                required
            >
            @error('name.id')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="description_id">Deskripsi <span class="text-danger">*</span></label>
            <textarea
                name="description[id]"
                class="form-control @error('description.id') is-invalid @enderror"
                id="description_id"
                rows="4"
                placeholder="Masukkan deskripsi singkat kegiatan ekstrakurikuler"
                required
            >{{ old('description.id', $isEdit ? $extracurricular->getTranslation('description', 'id', false) : '') }}</textarea>
            @error('description.id')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group mb-md-0">
            <label for="icon">Pilih Ikon (Lucide, Opsional)</label>
            <div class="d-flex align-items-center" style="gap: 12px;">
                <div
                    id="iconPreviewBox"
                    class="d-inline-flex align-items-center justify-content-center rounded border bg-light text-primary flex-shrink-0"
                    style="width: 42px; height: 42px;"
                    title="Pratinjau Ikon"
                >
                    @if($selectedIcon && isset($iconSvgs[$selectedIcon]))
                        {!! $iconSvgs[$selectedIcon] !!}
                    @else
                        <i class="fas fa-minus text-muted"></i>
                    @endif
                </div>
                <select name="icon" class="form-control @error('icon') is-invalid @enderror" id="icon">
                    <option value="">-- Tanpa Ikon --</option>
                    @foreach($iconOptions as $slug => $label)
                        <option value="{{ $slug }}" {{ $selectedIcon === $slug ? 'selected' : '' }}>
                            {{ $label }} ({{ $slug }})
                        </option>
                    @endforeach
                </select>
            </div>
            @error('icon')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group mb-0">
            <label for="image">Foto Dokumentasi {!! $isEdit ? '(Opsional)' : '<span class="text-danger">*</span>' !!}</label>
            <div class="mb-3 text-center p-2 bg-light rounded border">
                <img
                    id="ekskul_image_preview"
                    src="{{ $imagePreviewUrl ?: '' }}"
                    alt="Pratinjau Foto Ekstrakurikuler"
                    class="img-thumbnail {{ $imagePreviewUrl ? '' : 'd-none' }}"
                    style="max-height: 190px; width: 100%; object-fit: cover;"
                >
                <div id="ekskul_image_placeholder" class="py-4 text-muted {{ $imagePreviewUrl ? 'd-none' : '' }}">
                    <i class="fas fa-image fa-2x mb-2 d-block opacity-50"></i>
                    <small>Belum ada foto dipilih</small>
                </div>
                <div id="ekskul_image_info" class="small text-muted mt-2">
                    {{ $imagePreviewUrl ? 'Foto aktif saat ini' : '' }}
                </div>
            </div>
            <div class="custom-file">
                <input
                    type="file"
                    name="image"
                    id="image"
                    class="custom-file-input @error('image') is-invalid @enderror"
                    accept="image/*"
                    {{ $isEdit ? '' : 'required' }}
                >
                <label class="custom-file-label" for="image" data-browse="Pilih Foto">Pilih file gambar...</label>
            </div>
            <small class="form-text text-muted">
                {{ $isEdit ? 'Abaikan jika tidak ingin mengganti foto. ' : '' }}Format: JPG, JPEG, PNG, GIF, WEBP. Maks 10MB (otomatis dikompres di browser &amp; dikonversi ke WebP).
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
        const iconSvgs = {{ \Illuminate\Support\Js::from($iconSvgs) }};

        $('#icon').on('change', function () {
            const val = $(this).val();
            if (val && iconSvgs[val]) {
                $('#iconPreviewBox').html(iconSvgs[val]);
            } else {
                $('#iconPreviewBox').html('<i class="fas fa-minus text-muted"></i>');
            }
        });

        $('#image').on('change', function () {
            const input = this;
            const file = input.files && input.files[0];
            if (!file || !file.type.startsWith('image/')) return;

            $(input).next('.custom-file-label').text(file.name);
            const originalKB = (file.size / 1024).toFixed(0);
            $('#ekskul_image_info').text('Memproses pratinjau (' + originalKB + ' KB)...');

            const previewUrl = URL.createObjectURL(file);
            $('#ekskul_image_preview').attr('src', previewUrl).removeClass('d-none');
            $('#ekskul_image_placeholder').addClass('d-none');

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
                            $('#ekskul_image_info').html('<span class="text-success"><i class="fas fa-check-circle"></i> Dikompres otomatis: ' + originalKB + ' KB &rarr; ' + (compressed.size / 1024).toFixed(0) + ' KB</span>');
                        } else {
                            $('#ekskul_image_info').text('Siap diunggah (' + originalKB + ' KB)');
                        }
                    }, 'image/jpeg', 0.85);
                };
                img.src = previewUrl;
            } else {
                $('#ekskul_image_info').text('Siap diunggah (' + originalKB + ' KB)');
            }
        });
    });
</script>
@endpush
