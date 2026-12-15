@extends('adminlte::page')

@section('title', 'Tambah Fasilitas')

@section('content_header')
    <h1>Tambah Fasilitas</h1>
@stop

@section('content')
    <div class="card card-primary card-outline shadow-sm">
        <form action="{{ route('admin.facilities.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                @include('admin.facilities._form')
            </div>

            <div class="card-footer bg-white">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i> Simpan Fasilitas
                </button>
                <a href="{{ route('admin.facilities.index') }}" class="btn btn-default float-right">Batal</a>
            </div>
        </form>
    </div>
@stop
