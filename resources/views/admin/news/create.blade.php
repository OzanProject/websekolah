@extends('adminlte::page')

@section('title', 'Tambah Berita')

@section('content_header')
    <h1>Tambah Berita</h1>
@stop

@section('content')
    <div class="card card-primary card-outline shadow-sm">
        <form action="{{ route('admin.news.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                @include('admin.news._form')
            </div>

            <div class="card-footer bg-white">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i> Simpan Berita
                </button>
                <a href="{{ route('admin.news.index') }}" class="btn btn-default float-right">Batal</a>
            </div>
        </form>
    </div>
@stop
