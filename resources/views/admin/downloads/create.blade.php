@extends('adminlte::page')

@section('title', 'Tambah Dokumen Unduhan')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Tambah Dokumen Unduhan</h1>
        <a href="{{ route('admin.downloads.index') }}" class="btn btn-default btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    <form action="{{ route('admin.downloads.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="card card-primary card-outline shadow-sm">
            <div class="card-header bg-white">
                <h3 class="card-title font-weight-bold">Form Tambah Dokumen</h3>
            </div>
            <div class="card-body">
                @include('admin.downloads._form')
            </div>
            <div class="card-footer bg-white d-flex justify-content-between">
                <a href="{{ route('admin.downloads.index') }}" class="btn btn-default">Batal</a>
                <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save mr-1"></i> Simpan Dokumen</button>
            </div>
        </div>
    </form>
@stop

@section('js')
    @include('admin.downloads._form_js', ['isEdit' => false])
@stop
