@extends('adminlte::page')

@section('title', 'Edit Ekstrakurikuler')

@section('content_header')
    <h1>Edit Ekstrakurikuler</h1>
@stop

@section('content')
    <div class="card card-info card-outline shadow-sm">
        <form action="{{ route('admin.extracurriculars.update', $extracurricular->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('admin.extracurriculars._form', ['extracurricular' => $extracurricular, 'currentIcon' => $currentIcon])
            </div>

            <div class="card-footer bg-white">
                <button type="submit" class="btn btn-info">
                    <i class="fas fa-save mr-1"></i> Update Ekstrakurikuler
                </button>
                <a href="{{ route('admin.extracurriculars.index') }}" class="btn btn-default float-right">Batal</a>
            </div>
        </form>
    </div>
@stop
