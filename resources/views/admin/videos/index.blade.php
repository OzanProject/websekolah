@extends('adminlte::page')

@section('title', 'Video Profil')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Video Profil Sekolah</h1>
        <a href="{{ route('admin.videos.create') }}" class="btn btn-primary btn-sm px-3">
            <i class="fas fa-plus mr-1"></i> Tambah Video
        </a>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table id="videosTable" class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr>
                            <th style="width: 50px" class="text-center">No</th>
                            <th style="width: 110px" class="text-center">Thumbnail</th>
                            <th>Judul</th>
                            <th>URL YouTube</th>
                            <th style="width: 110px" class="text-center">Status</th>
                            <th style="width: 140px" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($videos as $index => $item)
                            @php
                                $ytId = null;
                                if (preg_match('/(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?.*?v=|embed\/|shorts\/|live\/))([A-Za-z0-9_-]{11})/i', (string) $item->url, $m)) {
                                    $ytId = $m[1];
                                }
                            @endphp
                            <tr>
                                <td class="text-center align-middle">{{ $index + 1 }}</td>
                                <td class="text-center align-middle">
                                    @if($ytId)
                                        <img src="https://img.youtube.com/vi/{{ $ytId }}/mqdefault.jpg" alt="{{ $item->title }}" class="rounded border" style="width: 96px; height: 54px; object-fit: cover;">
                                    @else
                                        <span class="text-muted small"><i class="fab fa-youtube fa-lg"></i></span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    <strong>{{ $item->title }}</strong>
                                    @if($item->description)
                                        <div class="small text-muted">{{ Str::limit($item->description, 70) }}</div>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    <a href="{{ $item->url }}" target="_blank" rel="noopener" class="text-info">
                                        <i class="fas fa-external-link-alt mr-1"></i>{{ Str::limit($item->url, 42) }}
                                    </a>
                                </td>
                                <td class="text-center align-middle">
                                    @if($item->is_active)
                                        <span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i> Aktif</span>
                                    @else
                                        <span class="badge badge-secondary">Tidak Aktif</span>
                                    @endif
                                </td>
                                <td class="text-center align-middle">
                                    @if(!$item->is_active)
                                    <form action="{{ route('admin.videos.activate', $item->id) }}" method="POST" class="d-inline swal-delete-form" data-confirm-msg="Aktifkan video ini? Video lain akan otomatis dinonaktifkan.">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-success" title="Jadikan Aktif">
                                            <i class="fas fa-power-off"></i>
                                        </button>
                                    </form>
                                    @endif
                                    <a href="{{ route('admin.videos.edit', $item->id) }}" class="btn btn-sm btn-info" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('admin.videos.destroy', $item->id) }}" method="POST" class="d-inline swal-delete-form" data-confirm-msg="Apakah Anda yakin ingin menghapus video ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        $(function () {
            $('#videosTable').DataTable({
                paging: true,
                lengthChange: true,
                searching: true,
                ordering: true,
                info: true,
                autoWidth: false,
                responsive: false,
                columnDefs: [
                    { orderable: false, targets: [1, 5] }
                ],
                language: {
                    url: "//cdn.datatables.net/plug-ins/1.10.25/i18n/Indonesian.json"
                }
            });
        });
    </script>
@stop
