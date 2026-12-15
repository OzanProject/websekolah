@extends('adminlte::page')

@section('title', 'Backup & Restore Database')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="m-0">Backup &amp; Restore Database</h1>
            <small class="text-muted">Cadangkan dan pulihkan database website secara aman.</small>
        </div>
    </div>
@stop

@section('content')
    <div class="row">
        <!-- Panel Daftar Backup -->
        <div class="col-md-8">
            <div class="card card-primary card-outline shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-database mr-1 text-primary"></i> Daftar File Backup (SQL)</h3>
                    <form action="{{ route('admin.backups.create') }}" method="POST" id="form-backup" class="mb-0">
                        @csrf
                        <button type="button" class="btn btn-primary btn-sm" id="btnCreateBackup">
                            <i class="fas fa-plus mr-1"></i> Buat Backup Baru
                        </button>
                    </form>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Nama File</th>
                                    <th style="width: 110px">Ukuran</th>
                                    <th style="width: 170px">Tanggal Pembuatan</th>
                                    <th style="width: 180px" class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($backups as $backup)
                                    <tr>
                                        <td class="align-middle"><code>{{ $backup['filename'] }}</code></td>
                                        <td class="align-middle">{{ $backup['size'] }}</td>
                                        <td class="align-middle">{{ $backup['date'] }}</td>
                                        <td class="text-right align-middle text-nowrap">
                                            <a href="{{ route('admin.backups.download', $backup['filename']) }}" class="btn btn-sm btn-success" title="Download">
                                                <i class="fas fa-download"></i>
                                            </a>

                                            <button type="button"
                                                    class="btn btn-sm btn-warning btn-restore-backup"
                                                    data-filename="{{ $backup['filename'] }}"
                                                    title="Restore">
                                                <i class="fas fa-sync-alt"></i> Restore
                                            </button>

                                            <form action="{{ route('admin.backups.destroy', $backup['filename']) }}"
                                                  method="POST"
                                                  class="d-inline swal-delete-form"
                                                  data-confirm-msg="File backup '{{ $backup['filename'] }}' akan dihapus secara permanen.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">Belum ada file backup database.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Restore Upload -->
        <div class="col-md-4">
            <div class="card card-warning card-outline shadow-sm">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-upload mr-1 text-warning"></i> Upload SQL &amp; Restore</h3>
                </div>
                <form action="{{ route('admin.backups.restore') }}" method="POST" enctype="multipart/form-data" id="form-upload-restore">
                    @csrf
                    <div class="card-body">
                        <div class="callout callout-warning">
                            <p class="text-sm mb-0">Anda dapat melakukan restore dari file <code>.sql</code> eksternal. <strong>Peringatan:</strong> Aksi ini akan menimpa (overwrite) seluruh database saat ini!</p>
                        </div>
                        <div class="form-group mb-0">
                            <label for="backup_file">Pilih File (.sql)</label>
                            <input type="file" class="form-control-file @error('backup_file') is-invalid @enderror" id="backup_file" name="backup_file" accept=".sql" required>
                            @error('backup_file')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                            @enderror
                            <small class="text-muted d-block mt-1">Maksimal 100 MB, format file SQL.</small>
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <button type="button" class="btn btn-warning btn-block font-weight-bold" id="btnUploadRestore">
                            <i class="fas fa-exclamation-triangle mr-1"></i> Upload &amp; Restore Database
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Hidden Restore Form -->
    <form id="restore-form" action="{{ route('admin.backups.restore') }}" method="POST" class="d-none">
        @csrf
        <input type="hidden" name="filename" id="restore-filename">
    </form>
@stop

@section('css')
<style>
    .card-header::after {
        display: none;
    }
</style>
@stop

@section('js')
<script>
$(function () {
    function escapeHtml(text) {
        return $('<div>').text(text).html();
    }

    $('#btnCreateBackup').on('click', function () {
        Swal.fire({
            title: 'Buat Backup Database?',
            text: 'Proses ini mungkin memerlukan waktu beberapa saat tergantung ukuran database.',
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Buat Sekarang!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Sedang Memproses...',
                    text: 'Mohon tunggu, sedang men-generate file SQL.',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });
                $('#form-backup').trigger('submit');
            }
        });
    });

    $(document).on('click', '.btn-restore-backup', function () {
        const filename = $(this).data('filename');
        Swal.fire({
            title: 'PERINGATAN KRITIKAL!',
            html: 'Anda akan me-restore database dari file:<br><code>' + escapeHtml(filename) + '</code><br><br><b>Semua data saat ini akan ditimpa!</b> Pastikan Anda yakin sebelum melanjutkan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#f39c12',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, RESTORE SEKARANG!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#restore-filename').val(filename);
                Swal.fire({
                    title: 'Sedang Merestore...',
                    text: 'Jangan tutup halaman ini. Menimpa database membutuhkan waktu.',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });
                $('#restore-form').trigger('submit');
            }
        });
    });

    $('#btnUploadRestore').on('click', function () {
        const fileInput = document.getElementById('backup_file');
        if (!fileInput.files || fileInput.files.length === 0) {
            Swal.fire('Error', 'Pilih file .sql terlebih dahulu!', 'error');
            return;
        }

        Swal.fire({
            title: 'PERINGATAN KRITIKAL!',
            text: 'Anda akan me-restore database dari file yang diupload. Seluruh data saat ini akan dihapus dan diganti! Yakin melanjutkan?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#f39c12',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, UPLOAD & RESTORE!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Sedang Upload & Restore...',
                    text: 'Jangan tutup halaman ini. Proses ini mungkin memakan waktu agak lama.',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });
                $('#form-upload-restore').trigger('submit');
            }
        });
    });
});
</script>
@stop
