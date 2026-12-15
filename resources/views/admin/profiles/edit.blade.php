@extends('adminlte::page')

@section('title', 'Profil Sekolah')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1 class="m-0"><i class="fas fa-school mr-2 text-primary"></i>Profil Sekolah</h1>
        <button type="submit" form="schoolProfileForm" class="btn btn-success shadow-sm">
            <i class="fas fa-save mr-1"></i> Simpan Semua Perubahan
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
        $kepsekPreviewUrl = $profile->kepsek_image
            ? (filter_var($profile->kepsek_image, FILTER_VALIDATE_URL) ? $profile->kepsek_image : asset('storage/' . ltrim($profile->kepsek_image, '/')))
            : null;
        $misiListId = old('misi.id', $profile->getTranslation('misi', 'id', false) ?: []);
        if (empty($misiListId)) {
            $misiListId = [''];
        }
    @endphp

    <form id="schoolProfileForm" action="{{ route('admin.profiles.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="card card-primary card-outline card-outline-tabs shadow-sm">
            <div class="card-header p-0 border-bottom-0">
                <ul class="nav nav-tabs" id="profileTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="tab-sambutan-link" data-toggle="pill" href="#tab-sambutan" role="tab" aria-controls="tab-sambutan" aria-selected="true">
                            <i class="fas fa-user-tie mr-1"></i> Sambutan Kepsek
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-visimisi-link" data-toggle="pill" href="#tab-visimisi" role="tab" aria-controls="tab-visimisi" aria-selected="false">
                            <i class="fas fa-bullseye mr-1"></i> Visi &amp; Misi
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-statistik-link" data-toggle="pill" href="#tab-statistik" role="tab" aria-controls="tab-statistik" aria-selected="false">
                            <i class="fas fa-chart-bar mr-1"></i> Statistik
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-kontak-link" data-toggle="pill" href="#tab-kontak" role="tab" aria-controls="tab-kontak" aria-selected="false">
                            <i class="fas fa-map-marked-alt mr-1"></i> Kontak &amp; Maps
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-sosmed-link" data-toggle="pill" href="#tab-sosmed" role="tab" aria-controls="tab-sosmed" aria-selected="false">
                            <i class="fab fa-whatsapp mr-1"></i> Sosmed &amp; WhatsApp
                        </a>
                    </li>
                </ul>
            </div>

            <div class="card-body">
                <div class="tab-content" id="profileTabsContent">

                    <!-- TAB 1: SAMBUTAN KEPSEK -->
                    <div class="tab-pane fade show active" id="tab-sambutan" role="tabpanel" aria-labelledby="tab-sambutan-link">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="kepsek_image">Foto Kepala Sekolah (Opsional)</label>
                                    <div class="mb-3 text-center p-3 bg-light rounded border">
                                        <img
                                            id="kepsek_image_preview"
                                            src="{{ $kepsekPreviewUrl ?: 'https://ui-avatars.com/api/?name=' . urlencode($profile->kepsek_name ?: 'Kepala Sekolah') . '&size=256&background=1E3A8A&color=fff' }}"
                                            alt="Preview Foto Kepala Sekolah"
                                            class="img-thumbnail"
                                            style="max-height: 220px; width: auto; object-fit: cover;"
                                        >
                                        <div id="kepsek_image_info" class="small text-muted mt-2">
                                            {{ $kepsekPreviewUrl ? 'Foto aktif saat ini' : 'Belum ada foto diunggah' }}
                                        </div>
                                    </div>
                                    <div class="custom-file">
                                        <input type="file" name="kepsek_image" id="kepsek_image" class="custom-file-input @error('kepsek_image') is-invalid @enderror" accept="image/*">
                                        <label class="custom-file-label" for="kepsek_image" data-browse="Pilih Foto">Pilih file gambar...</label>
                                    </div>
                                    <small class="form-text text-muted">
                                        Format: JPG, JPEG, PNG, GIF, WEBP. Maks 10MB (otomatis dikompres di browser &amp; dikonversi ke WebP).
                                    </small>
                                    @error('kepsek_image')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="kepsek_name">Nama Kepala Sekolah</label>
                                    <input type="text" name="kepsek_name" id="kepsek_name" class="form-control @error('kepsek_name') is-invalid @enderror" value="{{ old('kepsek_name', $profile->kepsek_name) }}" placeholder="Contoh: Drs. H. Asep Mulyana, M.Pd">
                                    @error('kepsek_name')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="form-group mb-0">
                                    <label for="sambutan_content_id">Isi Sambutan</label>
                                    <textarea name="sambutan_content[id]" id="sambutan_content_id" class="form-control tinymce @error('sambutan_content.id') is-invalid @enderror" rows="8" placeholder="Tuliskan pesan sambutan di sini...">{{ old('sambutan_content.id', $profile->getTranslation('sambutan_content', 'id', false)) }}</textarea>
                                    @error('sambutan_content.id')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: VISI & MISI -->
                    <div class="tab-pane fade" id="tab-visimisi" role="tabpanel" aria-labelledby="tab-visimisi-link">
                        <div class="form-group">
                            <label for="visi_id">Visi Sekolah <span class="text-danger">*</span></label>
                            <textarea name="visi[id]" id="visi_id" class="form-control @error('visi.id') is-invalid @enderror" rows="3" required placeholder="Tuliskan visi sekolah...">{{ old('visi.id', $profile->getTranslation('visi', 'id', false)) }}</textarea>
                            @error('visi.id')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group mb-0">
                            <label>Misi Sekolah</label>
                            <div id="misi-container-id">
                                @foreach($misiListId as $misi)
                                    <div class="input-group mb-2 misi-row">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-bullseye text-warning"></i></span>
                                        </div>
                                        <input type="text" name="misi[id][]" class="form-control" value="{{ $misi }}" placeholder="Tuliskan poin misi...">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-danger btn-remove-misi" title="Hapus poin misi">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addMisi('id')">
                                <i class="fas fa-plus mr-1"></i> Tambah Poin Misi
                            </button>
                        </div>
                    </div>

                    <!-- TAB 3: STATISTIK -->
                    <div class="tab-pane fade" id="tab-statistik" role="tabpanel" aria-labelledby="tab-statistik-link">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="stat_student">Jumlah Siswa <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-users text-primary"></i></span></div>
                                        <input type="number" min="0" name="stat_student" id="stat_student" class="form-control @error('stat_student') is-invalid @enderror" value="{{ old('stat_student', $profile->stat_student) }}" required>
                                        @error('stat_student')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="stat_teacher">Jumlah Guru &amp; Staf <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-chalkboard-teacher text-success"></i></span></div>
                                        <input type="number" min="0" name="stat_teacher" id="stat_teacher" class="form-control @error('stat_teacher') is-invalid @enderror" value="{{ old('stat_teacher', $profile->stat_teacher) }}" required>
                                        @error('stat_teacher')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="stat_class">Rombongan Belajar (Kelas) <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-book-open text-info"></i></span></div>
                                        <input type="number" min="0" name="stat_class" id="stat_class" class="form-control @error('stat_class') is-invalid @enderror" value="{{ old('stat_class', $profile->stat_class) }}" required>
                                        @error('stat_class')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="stat_achievement">Prestasi Diraih <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-award text-warning"></i></span></div>
                                        <input type="number" min="0" name="stat_achievement" id="stat_achievement" class="form-control @error('stat_achievement') is-invalid @enderror" value="{{ old('stat_achievement', $profile->stat_achievement) }}" required>
                                        @error('stat_achievement')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 4: KONTAK & MAPS -->
                    <div class="tab-pane fade" id="tab-kontak" role="tabpanel" aria-labelledby="tab-kontak-link">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="contact_address">Alamat Lengkap</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span></div>
                                        <input type="text" name="contact_address" id="contact_address" class="form-control @error('contact_address') is-invalid @enderror" value="{{ old('contact_address', $profile->contact_address) }}">
                                        @error('contact_address')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="contact_phone">Telepon</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-phone"></i></span></div>
                                        <input type="text" name="contact_phone" id="contact_phone" class="form-control @error('contact_phone') is-invalid @enderror" value="{{ old('contact_phone', $profile->contact_phone) }}">
                                        @error('contact_phone')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="contact_email">Email</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-envelope"></i></span></div>
                                        <input type="email" name="contact_email" id="contact_email" class="form-control @error('contact_email') is-invalid @enderror" value="{{ old('contact_email', $profile->contact_email) }}">
                                        @error('contact_email')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="contact_hours">Jam Operasional</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
                                        <input type="text" name="contact_hours" id="contact_hours" class="form-control @error('contact_hours') is-invalid @enderror" value="{{ old('contact_hours', $profile->contact_hours) }}" placeholder="Senin - Jumat: 07.00 - 15.00 WIB">
                                        @error('contact_hours')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="contact_map">Link Google Maps (Embed URL)</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-map"></i></span></div>
                                        <input type="text" name="contact_map" id="contact_map" class="form-control @error('contact_map') is-invalid @enderror" value="{{ old('contact_map', $profile->contact_map) }}" placeholder="https://www.google.com/maps/embed?pb=...">
                                        @error('contact_map')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                    <small class="form-text text-muted">
                                        Anda boleh langsung paste kode <code>&lt;iframe&gt;</code> penuh dari Google Maps (Share &rarr; Embed a map) atau hanya URL <code>src</code>-nya — sistem akan mengekstrak URL-nya otomatis.
                                    </small>

                                    <div id="map_preview_container" class="mt-3 rounded overflow-hidden border {{ old('contact_map', $profile->contact_map) ? '' : 'd-none' }}" style="height: 220px;">
                                        <iframe id="map_preview" title="Pratinjau Peta Lokasi Sekolah" src="{{ old('contact_map', $profile->contact_map) }}" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 5: SOSMED & WHATSAPP -->
                    <div class="tab-pane fade" id="tab-sosmed" role="tabpanel" aria-labelledby="tab-sosmed-link">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="text-primary mb-3"><i class="fas fa-share-alt mr-1"></i> Sosial Media</h5>
                                <div class="form-group">
                                    <label for="social_facebook">Link Facebook</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fab fa-facebook-f"></i></span></div>
                                        <input type="url" name="social_facebook" id="social_facebook" class="form-control @error('social_facebook') is-invalid @enderror" value="{{ old('social_facebook', $profile->social_facebook) }}" placeholder="https://facebook.com/...">
                                        @error('social_facebook')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="social_instagram">Link Instagram</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fab fa-instagram"></i></span></div>
                                        <input type="url" name="social_instagram" id="social_instagram" class="form-control @error('social_instagram') is-invalid @enderror" value="{{ old('social_instagram', $profile->social_instagram) }}" placeholder="https://instagram.com/...">
                                        @error('social_instagram')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="social_youtube">Link YouTube</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fab fa-youtube"></i></span></div>
                                        <input type="url" name="social_youtube" id="social_youtube" class="form-control @error('social_youtube') is-invalid @enderror" value="{{ old('social_youtube', $profile->social_youtube) }}" placeholder="https://youtube.com/...">
                                        @error('social_youtube')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <h5 class="text-success mb-3"><i class="fab fa-whatsapp mr-1"></i> WhatsApp (Floating Button)</h5>
                                <div class="form-group">
                                    <label for="contact_whatsapp">Nomor WhatsApp</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fab fa-whatsapp"></i></span></div>
                                        <input type="text" name="contact_whatsapp" id="contact_whatsapp" class="form-control @error('contact_whatsapp') is-invalid @enderror" value="{{ old('contact_whatsapp', $profile->contact_whatsapp) }}" placeholder="Contoh: 6282260101234">
                                        @error('contact_whatsapp')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                    <small class="form-text text-muted">Format <code>08xx</code> atau <code>+62</code> akan otomatis dinormalisasi menjadi <code>628xx</code> saat disimpan.</small>
                                </div>

                                <div class="form-group">
                                    <label for="whatsapp_message">Pesan Otomatis WhatsApp (Template)</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-comment-dots"></i></span></div>
                                        <input type="text" name="whatsapp_message" id="whatsapp_message" class="form-control @error('whatsapp_message') is-invalid @enderror" value="{{ old('whatsapp_message', $profile->whatsapp_message) }}" placeholder="Contoh: Halo Admin, saya ingin bertanya...">
                                        @error('whatsapp_message')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="whatsapp_greeting">Pesan Sambutan (Di Dalam Kotak Hijau)</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-hand-sparkles"></i></span></div>
                                        <input type="text" name="whatsapp_greeting" id="whatsapp_greeting" class="form-control @error('whatsapp_greeting') is-invalid @enderror" value="{{ old('whatsapp_greeting', $profile->whatsapp_greeting) }}" placeholder="Contoh: Halo! Ada yang bisa kami bantu seputar PPDB?">
                                        @error('whatsapp_greeting')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <small class="text-muted"><i class="fas fa-info-circle mr-1"></i> Semua perubahan di seluruh tab akan disimpan sekaligus.</small>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save mr-1"></i> Simpan Semua Perubahan
                </button>
            </div>
        </div>
    </form>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            // 1. Auto-switch ke tab yang memiliki error validasi, atau ingat tab terakhir
            var $firstInvalid = $('.tab-pane .is-invalid').first();
            if ($firstInvalid.length) {
                var errorTabId = $firstInvalid.closest('.tab-pane').attr('id');
                $('#profileTabs a[href="#' + errorTabId + '"]').tab('show');
            } else {
                var savedTab = sessionStorage.getItem('admin_profile_active_tab');
                if (savedTab && $('#profileTabs a[href="' + savedTab + '"]').length) {
                    $('#profileTabs a[href="' + savedTab + '"]').tab('show');
                }
            }

            $('#profileTabs a[data-toggle="pill"]').on('shown.bs.tab', function (e) {
                sessionStorage.setItem('admin_profile_active_tab', $(e.target).attr('href'));
            });

            // 2. Inisialisasi TinyMCE dengan aturan elemen aman bawaan
            tinymce.init({
                selector: '.tinymce',
                plugins: 'advlist autolink lists link image charmap preview anchor pagebreak code media table',
                toolbar_mode: 'floating',
                toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | code media table',
                height: 380,
                images_upload_url: '{{ route("admin.upload.tinymce") }}',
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

            // 3. Live Preview + Kompresi Otomatis di Browser untuk Foto Kepsek
            $('#kepsek_image').on('change', function () {
                var input = this;
                var file = input.files && input.files[0];
                if (!file || !file.type.startsWith('image/')) return;

                $(input).next('.custom-file-label').text(file.name);
                var originalKB = (file.size / 1024).toFixed(0);
                $('#kepsek_image_info').text('Memproses pratinjau (' + originalKB + ' KB)...');

                var previewUrl = URL.createObjectURL(file);
                $('#kepsek_image_preview').attr('src', previewUrl);

                // Kompres otomatis bila ukuran > 1 MB (dan bukan GIF animasi)
                if (file.size > 1024 * 1024 && file.type !== 'image/gif') {
                    var img = new Image();
                    img.onload = function () {
                        var maxDim = 1200;
                        var w = img.naturalWidth;
                        var h = img.naturalHeight;
                        if (w > maxDim || h > maxDim) {
                            if (w >= h) { h = Math.round((h * maxDim) / w); w = maxDim; }
                            else { w = Math.round((w * maxDim) / h); h = maxDim; }
                        }
                        var canvas = document.createElement('canvas');
                        canvas.width = w;
                        canvas.height = h;
                        canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                        canvas.toBlob(function (blob) {
                            URL.revokeObjectURL(previewUrl);
                            if (blob && blob.size < file.size && typeof DataTransfer !== 'undefined') {
                                var baseName = file.name.replace(/\.[^/.]+$/, '');
                                var compressed = new File([blob], baseName + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
                                var dt = new DataTransfer();
                                dt.items.add(compressed);
                                input.files = dt.files;
                                $('#kepsek_image_info').html('<span class="text-success"><i class="fas fa-check-circle"></i> Dikompres otomatis: ' + originalKB + ' KB &rarr; ' + (compressed.size / 1024).toFixed(0) + ' KB</span>');
                            } else {
                                $('#kepsek_image_info').text('Siap diunggah (' + originalKB + ' KB)');
                            }
                        }, 'image/jpeg', 0.85);
                    };
                    img.src = previewUrl;
                } else {
                    $('#kepsek_image_info').text('Siap diunggah (' + originalKB + ' KB)');
                }
            });

            // 4. Tambah & Hapus Poin Misi
            window.addMisi = function(locale) {
                var html = `
                    <div class="input-group mb-2 misi-row">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-bullseye text-warning"></i></span>
                        </div>
                        <input type="text" name="misi[${locale}][]" class="form-control" placeholder="Tuliskan poin misi...">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-danger btn-remove-misi" title="Hapus poin misi"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                `;
                $('#misi-container-' + locale).append(html);
            };

            $(document).on('click', '.btn-remove-misi', function() {
                if ($('.misi-row').length > 1) {
                    $(this).closest('.misi-row').remove();
                } else {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Oops...',
                        text: 'Harus ada minimal 1 poin misi!'
                    });
                }
            });

            // 5. Auto-extract src jika paste full <iframe> Google Maps + Live Preview Aman
            var allowedMapHosts = ['www.google.com', 'maps.google.com', 'www.openstreetmap.org'];
            $('#contact_map').on('input paste', function() {
                var $input = $(this);
                setTimeout(function () {
                    var val = ($input.val() || '').trim();
                    var iframeMatch = val.match(/<iframe[^>]+src=["']([^"']+)["']/i);
                    if (iframeMatch && iframeMatch[1]) {
                        val = iframeMatch[1].trim();
                        $input.val(val);
                    }

                    if (!val) {
                        $('#map_preview_container').addClass('d-none');
                        $('#map_preview').attr('src', '');
                        return;
                    }

                    try {
                        var parsed = new URL(val);
                        if (parsed.protocol === 'https:' && allowedMapHosts.includes(parsed.hostname.toLowerCase())) {
                            $('#map_preview').attr('src', val);
                            $('#map_preview_container').removeClass('d-none');
                        } else {
                            $('#map_preview_container').addClass('d-none');
                        }
                    } catch (e) {
                        $('#map_preview_container').addClass('d-none');
                    }
                }, 0);
            });
        });
    </script>
@stop
