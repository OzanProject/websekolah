@extends('adminlte::page')

@section('title', 'Tambah Foto Galeri')

@section('content_header')
    <h1>Tambah Foto Galeri</h1>
@stop

@section('content')
    <div class="card card-primary">
        <form id="galleryUploadForm" action="{{ route('admin.galleries.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                <div class="form-group">
                    <label for="title_id">Judul / Deskripsi Singkat Foto (Opsional)</label>
                    <input type="text" name="title[id]" class="form-control" id="title_id" value="{{ old('title.id') }}" placeholder="Contoh: Kegiatan Sekolah">
                    <small class="form-text text-muted">Jika dikosongkan, nama file asli akan otomatis digunakan sebagai judul. Jika Anda mengunggah banyak file dan mengisi ini, akan otomatis diberi nomor urut.</small>
                </div>

                <div class="form-group">
                    <label for="images">File Foto/Gambar (Bisa pilih banyak sekaligus)</label>
                    <input type="file" name="images[]" class="form-control-file @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror" id="images" required accept="image/*" multiple>
                    <small class="form-text text-muted">Format: JPG, JPEG, PNG, GIF, WEBP. Foto berukuran besar akan otomatis dikompres di browser dan diunggah bertahap agar cepat &amp; bebas error ukuran server.</small>
                    @error('images')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                    @error('images.*')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Ringkasan & Preview File Terpilih -->
                <div id="selectedFilesInfo" class="alert alert-light border d-none mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong><i class="fas fa-images mr-1 text-primary"></i> <span id="selectedCount">0</span> foto dipilih</strong>
                        <span class="badge badge-info" id="selectedSize">0 MB</span>
                    </div>
                    <div id="previewGrid" class="d-flex flex-wrap" style="gap: 8px;"></div>
                </div>

                <!-- Progress Bar Upload -->
                <div id="uploadProgressWrapper" class="d-none mt-3">
                    <div class="d-flex justify-content-between mb-1">
                        <small id="uploadStatusText" class="font-weight-bold text-primary">Menyiapkan foto...</small>
                        <small id="uploadPercentText" class="font-weight-bold">0%</small>
                    </div>
                    <div class="progress" style="height: 20px;">
                        <div id="uploadProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width: 0%">0%</div>
                    </div>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" id="btnSubmitGallery" class="btn btn-primary">
                    <i class="fas fa-upload mr-1"></i> Simpan Foto
                </button>
                <a href="{{ route('admin.galleries.index') }}" id="btnCancelGallery" class="btn btn-default float-right">Batal</a>
            </div>
        </form>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('galleryUploadForm');
    const fileInput = document.getElementById('images');
    const titleInput = document.getElementById('title_id');
    const infoBox = document.getElementById('selectedFilesInfo');
    const countEl = document.getElementById('selectedCount');
    const sizeEl = document.getElementById('selectedSize');
    const previewGrid = document.getElementById('previewGrid');
    const progressWrapper = document.getElementById('uploadProgressWrapper');
    const progressBar = document.getElementById('uploadProgressBar');
    const statusText = document.getElementById('uploadStatusText');
    const percentText = document.getElementById('uploadPercentText');
    const submitBtn = document.getElementById('btnSubmitGallery');
    const cancelBtn = document.getElementById('btnCancelGallery');

    const MAX_DIMENSION = 1600;
    const COMPRESS_QUALITY = 0.82;
    const MAX_BATCH_FILES = 3;
    const MAX_BATCH_BYTES = 3 * 1024 * 1024; // 3 MB per batch (aman di bawah limit default 8M PHP)

    function formatMB(bytes) {
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function setProgress(percent, text) {
        const clamped = Math.max(0, Math.min(100, Math.round(percent)));
        progressBar.style.width = clamped + '%';
        progressBar.textContent = clamped + '%';
        percentText.textContent = clamped + '%';
        if (text) statusText.textContent = text;
    }

    fileInput.addEventListener('change', function () {
        const files = Array.from(this.files || []);
        previewGrid.innerHTML = '';

        if (!files.length) {
            infoBox.classList.add('d-none');
            return;
        }

        const totalBytes = files.reduce((sum, f) => sum + f.size, 0);
        countEl.textContent = files.length;
        sizeEl.textContent = formatMB(totalBytes);
        infoBox.classList.remove('d-none');

        files.slice(0, 12).forEach(file => {
            if (!file.type.startsWith('image/')) return;
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.onload = () => URL.revokeObjectURL(img.src);
            img.className = 'img-thumbnail';
            img.style.width = '72px';
            img.style.height = '72px';
            img.style.objectFit = 'cover';
            img.title = file.name;
            previewGrid.appendChild(img);
        });

        if (files.length > 12) {
            const more = document.createElement('div');
            more.className = 'd-flex align-items-center justify-content-center bg-light border rounded text-muted font-weight-bold';
            more.style.width = '72px';
            more.style.height = '72px';
            more.textContent = '+' + (files.length - 12);
            previewGrid.appendChild(more);
        }
    });

    function compressImage(file) {
        return new Promise((resolve) => {
            // Biarkan GIF asli agar animasi tidak hilang
            if (!file.type.startsWith('image/') || file.type === 'image/gif') {
                resolve(file);
                return;
            }

            const img = new Image();
            const objectUrl = URL.createObjectURL(file);

            img.onload = function () {
                URL.revokeObjectURL(objectUrl);

                let width = img.naturalWidth;
                let height = img.naturalHeight;

                if (width > MAX_DIMENSION || height > MAX_DIMENSION) {
                    if (width >= height) {
                        height = Math.round((height * MAX_DIMENSION) / width);
                        width = MAX_DIMENSION;
                    } else {
                        width = Math.round((width * MAX_DIMENSION) / height);
                        height = MAX_DIMENSION;
                    }
                }

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, width, height);

                const outputType = 'image/jpeg';
                canvas.toBlob((blob) => {
                    if (!blob || blob.size >= file.size) {
                        // Pakai file asli jika hasil kompresi tidak lebih kecil
                        resolve(file);
                        return;
                    }

                    const baseName = file.name.replace(/\.[^/.]+$/, '');
                    const compressedFile = new File([blob], baseName + '.jpg', {
                        type: outputType,
                        lastModified: Date.now(),
                    });
                    resolve(compressedFile);
                }, outputType, COMPRESS_QUALITY);
            };

            img.onerror = function () {
                URL.revokeObjectURL(objectUrl);
                resolve(file);
            };

            img.src = objectUrl;
        });
    }

    function createBatches(files) {
        const batches = [];
        let currentBatch = [];
        let currentBytes = 0;

        files.forEach(file => {
            if (
                currentBatch.length > 0 &&
                (currentBatch.length >= MAX_BATCH_FILES || currentBytes + file.size > MAX_BATCH_BYTES)
            ) {
                batches.push(currentBatch);
                currentBatch = [];
                currentBytes = 0;
            }
            currentBatch.push(file);
            currentBytes += file.size;
        });

        if (currentBatch.length > 0) {
            batches.push(currentBatch);
        }

        return batches;
    }

    form.addEventListener('submit', async function (e) {
        const originalFiles = Array.from(fileInput.files || []);
        if (!originalFiles.length) return;

        e.preventDefault();

        submitBtn.disabled = true;
        cancelBtn.classList.add('disabled');
        fileInput.disabled = true;
        progressWrapper.classList.remove('d-none');

        try {
            // Tahap 1: Kompresi gambar di browser (0% - 40%)
            const compressedFiles = [];
            for (let i = 0; i < originalFiles.length; i++) {
                setProgress(((i + 1) / originalFiles.length) * 40, `Mengompres foto ${i + 1} dari ${originalFiles.length}...`);
                const compressed = await compressImage(originalFiles[i]);
                compressedFiles.push(compressed);
            }

            // Tahap 2: Upload bertahap per batch kecil (40% - 100%)
            const batches = createBatches(compressedFiles);
            const totalCount = compressedFiles.length;
            let startIndex = 1;
            let redirectUrl = "{{ route('admin.galleries.index') }}";

            for (let b = 0; b < batches.length; b++) {
                const batch = batches[b];
                const isLast = b === batches.length - 1;
                const progressStart = 40 + (b / batches.length) * 60;
                setProgress(progressStart, `Mengunggah batch ${b + 1} dari ${batches.length} (${batch.length} foto)...`);

                const formData = new FormData();
                formData.append('_token', '{{ csrf_token() }}');
                if (titleInput.value.trim() !== '') {
                    formData.append('title[id]', titleInput.value.trim());
                }
                formData.append('start_index', String(startIndex));
                formData.append('total_count', String(totalCount));
                formData.append('is_last_batch', isLast ? '1' : '0');

                batch.forEach(file => {
                    formData.append('images[]', file, file.name);
                });

                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    const errorMsg = data.message ||
                        (data.errors ? Object.values(data.errors).flat().join(' ') : null) ||
                        `Gagal mengunggah batch ${b + 1} (HTTP ${response.status}).`;
                    throw new Error(errorMsg);
                }

                if (data.redirect) {
                    redirectUrl = data.redirect;
                }

                startIndex += batch.length;
                setProgress(40 + ((b + 1) / batches.length) * 60, `Batch ${b + 1} dari ${batches.length} selesai...`);
            }

            setProgress(100, 'Semua foto berhasil diunggah! Mengalihkan...');
            window.location.href = redirectUrl;
        } catch (err) {
            submitBtn.disabled = false;
            cancelBtn.classList.remove('disabled');
            fileInput.disabled = false;
            progressWrapper.classList.add('d-none');

            Swal.fire({
                icon: 'error',
                title: 'Upload Gagal',
                text: err.message || 'Terjadi kesalahan saat mengunggah foto.',
            });
        }
    });
});
</script>
@stop
