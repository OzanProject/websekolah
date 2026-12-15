@extends('adminlte::page')

@section('title', 'Tambah Halaman Baru')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Tambah Halaman Kustom</h1>
        <a href="{{ route('admin.pages.index') }}" class="btn btn-default btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    <form action="{{ route('admin.pages.store') }}" method="POST">
        @csrf
        <div class="card card-primary card-outline shadow-sm">
            <div class="card-header bg-white">
                <h3 class="card-title font-weight-bold">Form Halaman Kustom</h3>
            </div>
            <div class="card-body">
                @include('admin.pages._form')
            </div>
            <div class="card-footer bg-white text-right">
                <a href="{{ route('admin.pages.index') }}" class="btn btn-default mr-2">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan Halaman</button>
            </div>
        </div>
    </form>
@stop

@section('js')
    @include('admin.pages._editor_js', ['isEdit' => false])
@stop
