@extends('adminlte::page')

@section('title', 'Tambah Testimoni')

@section('content_header')
    <h1>Tambah Testimoni</h1>
@stop

@section('content')
    <div class="card card-primary">
        <form action="{{ route('admin.testimonials.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                <div class="form-group">
                    <label for="name">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" id="name" placeholder="Contoh: Budi Santoso" value="{{ old('name') }}" required>
                    @error('name')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="role">Peran (Role)</label>
                    <input type="text" name="role" class="form-control @error('role') is-invalid @enderror" id="role" placeholder="Contoh: Alumni 2025, Orang Tua Siswa, Siswa Berprestasi" value="{{ old('role') }}" required>
                    @error('role')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Language Tabs -->
                <ul class="nav nav-tabs mb-4" id="langTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="id-tab" data-toggle="tab" href="#lang-id" role="tab">🇮🇩 Indonesia</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="en-tab" data-toggle="tab" href="#lang-en" role="tab">🇬🇧 English</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="ar-tab" data-toggle="tab" href="#lang-ar" role="tab">🇸🇦 العربية</a>
                    </li>
                </ul>

                <div class="tab-content" id="langTabsContent">
                    <!-- Tab Indonesia -->
                    <div class="tab-pane fade show active" id="lang-id" role="tabpanel">
                        <div class="form-group">
                            <label for="quote_id">Kutipan Testimoni (ID) <span class="text-danger">*</span></label>
                            <textarea name="quote[id]" class="form-control @error('quote.id') is-invalid @enderror" id="quote_id" rows="4" required>{{ old('quote.id') }}</textarea>
                            @error('quote.id')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <!-- Tab English -->
                    <div class="tab-pane fade" id="lang-en" role="tabpanel">
                        <div class="form-group">
                            <label for="quote_en">Kutipan Testimoni (EN)</label>
                            <textarea name="quote[en]" class="form-control" id="quote_en" rows="4">{{ old('quote.en') }}</textarea>
                        </div>
                    </div>

                    <!-- Tab Arabic -->
                    <div class="tab-pane fade" id="lang-ar" role="tabpanel">
                        <div class="form-group">
                            <label for="quote_ar">Kutipan Testimoni (AR)</label>
                            <textarea name="quote[ar]" class="form-control" id="quote_ar" rows="4" dir="rtl">{{ old('quote.ar') }}</textarea>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="avatar">Foto Profil (Avatar)</label>
                    <div class="mb-2">
                        <img id="avatarPreview" src="" alt="Preview Avatar" class="img-circle img-thumbnail d-none" style="width: 96px; height: 96px; object-fit: cover;">
                    </div>
                    <input type="file" name="avatar" class="form-control-file @error('avatar') is-invalid @enderror" id="avatar" accept="image/jpeg,image/png,image/gif,image/webp">
                    <small class="form-text text-muted">Opsional. Jika dikosongkan, sistem akan otomatis membuat avatar berdasarkan inisial nama. Format: JPG, PNG, WEBP. Maks: 10MB.</small>
                    @error('avatar')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Simpan Testimoni</button>
                <a href="{{ route('admin.testimonials.index') }}" class="btn btn-default float-right">Batal</a>
            </div>
        </form>
    </div>
@stop

@section('js')
<script>
    $('#avatar').on('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            $('#avatarPreview').attr('src', e.target.result).removeClass('d-none');
        };
        reader.readAsDataURL(file);
    });
</script>
@stop
