@extends('adminlte::page')

@section('title', 'Tambah Video')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Tambah Video Profil</h1>
        <a href="{{ route('admin.videos.index') }}" class="btn btn-default btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    <div class="card card-primary card-outline shadow-sm">
        <form action="{{ route('admin.videos.store') }}" method="POST">
            @csrf
            <div class="card-body">
                @include('admin.videos._form')
            </div>
            <div class="card-footer bg-white d-flex justify-content-between">
                <a href="{{ route('admin.videos.index') }}" class="btn btn-default">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan Video</button>
            </div>
        </form>
    </div>
@stop

@section('js')
    @include('admin.videos._preview_js')
@stop
