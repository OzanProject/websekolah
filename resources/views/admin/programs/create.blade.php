@extends('adminlte::page')

@section('title', 'Tambah Program Unggulan')

@section('content_header')
    <h1>Tambah Program Unggulan</h1>
@stop

@section('content')
    <div class="card card-primary card-outline shadow-sm">
        <form action="{{ route('admin.programs.store') }}" method="POST">
            @csrf
            <div class="card-body">
                @include('admin.programs._form')
            </div>

            <div class="card-footer bg-white">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i> Simpan
                </button>
                <a href="{{ route('admin.programs.index') }}" class="btn btn-default float-right">Batal</a>
            </div>
        </form>
    </div>
@stop
