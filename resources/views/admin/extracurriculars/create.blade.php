@extends('adminlte::page')

@section('title', 'Tambah Ekstrakurikuler')

@section('content_header')
    <h1>Tambah Ekstrakurikuler</h1>
@stop

@section('content')
    <div class="card card-primary card-outline shadow-sm">
        <form action="{{ route('admin.extracurriculars.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                @include('admin.extracurriculars._form')
            </div>

            <div class="card-footer bg-white">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i> Simpan Ekstrakurikuler
                </button>
                <a href="{{ route('admin.extracurriculars.index') }}" class="btn btn-default float-right">Batal</a>
            </div>
        </form>
    </div>
@stop
