@extends('adminlte::page')

@section('title', 'Edit Fasilitas')

@section('content_header')
    <h1>Edit Fasilitas</h1>
@stop

@section('content')
    <div class="card card-info card-outline shadow-sm">
        <form action="{{ route('admin.facilities.update', $facility->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('admin.facilities._form', ['facility' => $facility, 'currentIcon' => $currentIcon])
            </div>

            <div class="card-footer bg-white">
                <button type="submit" class="btn btn-info">
                    <i class="fas fa-save mr-1"></i> Update Fasilitas
                </button>
                <a href="{{ route('admin.facilities.index') }}" class="btn btn-default float-right">Batal</a>
            </div>
        </form>
    </div>
@stop
