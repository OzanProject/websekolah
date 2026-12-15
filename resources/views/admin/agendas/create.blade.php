@extends('adminlte::page')

@section('title', 'Tambah Agenda')

@section('content_header')
    <h1>Tambah Agenda</h1>
@stop

@section('content')
    <div class="card card-primary">
        <form action="{{ route('admin.agendas.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="form-group">
                    <label for="title">Judul Agenda <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control @error('title') is-invalid @enderror" id="title" value="{{ old('title') }}" placeholder="Masukkan judul agenda" required>
                    @error('title')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="form-group">
                    <label for="location">Lokasi <span class="text-danger">*</span></label>
                    <input type="text" name="location" class="form-control @error('location') is-invalid @enderror" id="location" value="{{ old('location') }}" placeholder="Masukkan lokasi agenda" required>
                    @error('location')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="date">Tanggal</label>
                    <input type="date" name="date" class="form-control @error('date') is-invalid @enderror" id="date" value="{{ old('date', date('Y-m-d')) }}" required>
                    @error('date')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                
                <div class="form-group">
                    <label for="time">Waktu Pelaksanaan</label>
                    <input type="text" name="time" class="form-control @error('time') is-invalid @enderror" id="time" placeholder="Contoh: 08:00 - Selesai" value="{{ old('time') }}" required>
                    @error('time')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>


            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Simpan Agenda</button>
                <a href="{{ route('admin.agendas.index') }}" class="btn btn-default float-right">Batal</a>
            </div>
        </form>
    </div>
@stop
