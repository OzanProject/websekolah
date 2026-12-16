@extends('adminlte::page')

@section('title', 'Pusat Unduhan')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 0.75rem;">
        <div>
            <h1 class="m-0 font-weight-bold">Pusat Unduhan &amp; Dokumen</h1>
            <small class="text-muted">Kelola file PDF, Word, Excel, PowerPoint, dan dokumen resmi sekolah secara aman.</small>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap: 0.5rem;">
            <button type="button" class="btn btn-danger btn-sm" id="btnDeleteSelected" style="display: none;">
                <i class="fas fa-trash mr-1"></i> Hapus Terpilih
            </button>
            <a href="{{ route('downloads.index') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-external-link-alt mr-1"></i> Halaman Publik
            </a>
            <a href="{{ route('admin.downloads.create') }}" class="btn btn-primary btn-sm px-3 shadow-sm">
                <i class="fas fa-plus mr-1"></i> Tambah Dokumen
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="row mb-3">
        <div class="col-md-4">
            <div class="info-box shadow-sm mb-2">
                <span class="info-box-icon bg-primary"><i class="fas fa-folder-open"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Dokumen</span>
                    <span class="info-box-number">{{ number_format($stats['total']) }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="info-box shadow-sm mb-2">
                <span class="info-box-icon bg-success"><i class="fas fa-globe"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Tayang di Publik</span>
                    <span class="info-box-number">{{ number_format($stats['active']) }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="info-box shadow-sm mb-2">
                <span class="info-box-icon bg-info"><i class="fas fa-download"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Kali Diunduh</span>
                    <span class="info-box-number">{{ number_format($stats['total_downloads']) }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table id="downloadsTable" class="table table-bordered table-striped table-hover w-100">
                    <thead>
                        <tr>
                            <th style="width: 34px" class="text-center">
                                <input type="checkbox" id="checkAll">
                            </th>
                            <th style="width: 45px" class="text-center">No</th>
                            <th>Judul &amp; Permalink</th>
                            <th style="width: 120px">Kategori</th>
                            <th style="width: 130px">Format &amp; Ukuran</th>
                            <th style="width: 90px" class="text-center">Unduhan</th>
                            <th style="width: 95px" class="text-center">Status</th>
                            <th style="width: 165px" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
$(function () {
    const table = $('#downloadsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('admin.downloads.index') }}",
        columns: [
            { data: 'checkbox', name: 'checkbox', orderable: false, searchable: false, className: 'text-center align-middle' },
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center align-middle' },
            { data: 'title', name: 'title', className: 'align-middle' },
            { data: 'category', name: 'category', className: 'align-middle' },
            { data: 'file_info', name: 'file_extension', className: 'align-middle' },
            { data: 'download_count', name: 'download_count', className: 'text-center align-middle' },
            { data: 'is_active', name: 'is_active', className: 'text-center align-middle' },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center align-middle text-nowrap' }
        ],
        language: {
            url: "//cdn.datatables.net/plug-ins/1.10.25/i18n/Indonesian.json"
        }
    });

    function toggleBulkBtn() {
        const count = $('.checkItem:checked').length;
        if (count > 0) {
            $('#btnDeleteSelected').fadeIn(150);
        } else {
            $('#btnDeleteSelected').fadeOut(150);
        }
    }

    $('#checkAll').on('click', function () {
        $('.checkItem').prop('checked', $(this).prop('checked'));
        toggleBulkBtn();
    });

    $('#downloadsTable tbody').on('change', '.checkItem', function () {
        const total = $('.checkItem').length;
        const checked = $('.checkItem:checked').length;
        $('#checkAll').prop('checked', total > 0 && total === checked);
        toggleBulkBtn();
    });

    table.on('draw', function () {
        $('#checkAll').prop('checked', false);
        toggleBulkBtn();
    });

    $('#btnDeleteSelected').on('click', function () {
        const ids = $('.checkItem:checked').map(function () { return $(this).val(); }).get();
        if (!ids.length) return;

        Swal.fire({
            title: 'Hapus Dokumen Terpilih?',
            text: `Anda akan menghapus ${ids.length} dokumen beserta file fisiknya secara permanen.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: "{{ route('admin.downloads.bulkDestroy') }}",
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    ids: ids
                },
                success: function (res) {
                    if (res.success) {
                        Swal.fire({
                            title: 'Terhapus!',
                            text: res.message,
                            icon: 'success',
                            timer: 1500,
                            showConfirmButton: false
                        });
                        table.ajax.reload(null, false);
                    }
                },
                error: function () {
                    Swal.fire('Gagal!', 'Terjadi kesalahan saat menghapus dokumen.', 'error');
                }
            });
        });
    });
});
</script>
@stop
