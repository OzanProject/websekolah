@extends('adminlte::page')

@section('title', 'Daftar Halaman Kustom')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Daftar Halaman Kustom</h1>
        <a href="{{ route('admin.pages.create') }}" class="btn btn-primary btn-sm px-3">
            <i class="fas fa-plus mr-1"></i> Tambah Halaman Baru
        </a>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table id="pagesTable" class="table table-bordered table-striped table-hover w-100">
                    <thead>
                        <tr>
                            <th style="width: 50px">No</th>
                            <th>Judul Halaman</th>
                            <th>URL Halaman</th>
                            <th style="width: 140px" class="text-center">Status</th>
                            <th style="width: 110px" class="text-center">Aksi</th>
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
            $('#pagesTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('admin.pages.index') }}",
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'title', name: 'title' },
                    { data: 'url', name: 'slug' },
                    { data: 'is_active', name: 'is_active', className: 'text-center' },
                    { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' }
                ],
                language: {
                    url: "//cdn.datatables.net/plug-ins/1.10.25/i18n/Indonesian.json"
                }
            });
        });
    </script>
@stop
