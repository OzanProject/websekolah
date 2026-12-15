@extends('adminlte::page')

@section('title', 'Edit Halaman')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Edit Halaman: {{ $page->title }}</h1>
        <a href="{{ route('admin.pages.index') }}" class="btn btn-default btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    <form action="{{ route('admin.pages.update', $page->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="card card-info card-outline shadow-sm">
            <div class="card-header bg-white">
                <h3 class="card-title font-weight-bold">Form Edit Halaman</h3>
            </div>
            <div class="card-body">
                @include('admin.pages._form', ['page' => $page])
            </div>
            <div class="card-footer bg-white text-right">
                <a href="{{ route('admin.pages.index') }}" class="btn btn-default mr-2">Kembali</a>
                <button type="submit" class="btn btn-info"><i class="fas fa-save mr-1"></i> Perbarui Halaman</button>
            </div>
        </div>
    </form>
@stop

@section('js')
    @include('admin.pages._editor_js', ['isEdit' => true])
@stop
