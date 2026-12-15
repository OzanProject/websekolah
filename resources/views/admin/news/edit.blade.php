@extends('adminlte::page')

@section('title', 'Edit Berita')

@section('content_header')
    <h1>Edit Berita</h1>
@stop

@section('content')
    <div class="card card-info card-outline shadow-sm">
        <form action="{{ route('admin.news.update', $news->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('admin.news._form', ['news' => $news])
            </div>

            <div class="card-footer bg-white">
                <button type="submit" class="btn btn-info">
                    <i class="fas fa-save mr-1"></i> Update Berita
                </button>
                <a href="{{ route('admin.news.index') }}" class="btn btn-default float-right">Batal</a>
            </div>
        </form>
    </div>
@stop
