@extends('adminlte::page')

@section('title', 'Edit Program Unggulan')

@section('content_header')
    <h1>Edit Program Unggulan</h1>
@stop

@section('content')
    <div class="card card-info card-outline shadow-sm">
        <form action="{{ route('admin.programs.update', $program->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('admin.programs._form', ['program' => $program, 'currentIcon' => $currentIcon])
            </div>

            <div class="card-footer bg-white">
                <button type="submit" class="btn btn-info">
                    <i class="fas fa-save mr-1"></i> Update Data
                </button>
                <a href="{{ route('admin.programs.index') }}" class="btn btn-default float-right">Batal</a>
            </div>
        </form>
    </div>
@stop
