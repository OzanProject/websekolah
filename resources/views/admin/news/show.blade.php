@extends('adminlte::page')

@section('title', 'Detail Berita')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Detail Berita</h1>
        <a href="{{ route('admin.news.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header bg-white">
            <h3 class="card-title font-weight-bold">{{ $news->title }}</h3>
            <div class="card-tools d-flex align-items-center flex-wrap" style="gap: 6px;">
                @if($news->category)
                    <span class="badge badge-warning text-dark"><i class="fas fa-tag mr-1"></i> {{ $news->category->name }}</span>
                @endif
                <span class="badge badge-info"><i class="far fa-calendar-alt mr-1"></i> {{ \Carbon\Carbon::parse($news->date)->translatedFormat('d F Y') }}</span>
                @if($news->author)
                    <span class="badge badge-secondary"><i class="fas fa-user mr-1"></i> {{ $news->author->name }}</span>
                @endif
                <span class="badge badge-light border"><i class="far fa-clock mr-1"></i> {{ $news->reading_time }} Menit Baca</span>
            </div>
        </div>
        <div class="card-body">
            @if($news->image)
                <div class="text-center mb-4">
                    <img src="{{ $news->image_url }}" alt="{{ $news->title }}" class="img-fluid rounded shadow-sm" style="max-height: 420px; object-fit: cover;">
                </div>
            @endif

            <div class="news-content" style="font-size: 1.05rem; line-height: 1.8;">
                {!! $news->formatted_content !!}
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
            <small class="text-muted">Slug: <code>/berita/{{ $news->slug }}</code></small>
            <div>
                <a href="{{ route('admin.news.edit', $news->id) }}" class="btn btn-info">
                    <i class="fas fa-edit mr-1"></i> Edit Berita
                </a>
                <a href="{{ route('news.show', $news->slug) }}" target="_blank" rel="noopener noreferrer" class="btn btn-success">
                    <i class="fas fa-external-link-alt mr-1"></i> Lihat di Website
                </a>
            </div>
        </div>
    </div>
@stop
