@extends('adminlte::page')

@section('title', 'Edit Video')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Edit Video Profil</h1>
        <a href="{{ route('admin.videos.index') }}" class="btn btn-default btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    <div class="card card-info card-outline shadow-sm">
        <form action="{{ route('admin.videos.update', $video->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('admin.videos._form', ['video' => $video])
            </div>
            <div class="card-footer bg-white d-flex justify-content-between">
                <a href="{{ route('admin.videos.index') }}" class="btn btn-default">Batal</a>
                <button type="submit" class="btn btn-info"><i class="fas fa-save mr-1"></i> Update Video</button>
            </div>
        </form>
    </div>
@stop

@section('js')
    @include('admin.videos._preview_js')
@stop
