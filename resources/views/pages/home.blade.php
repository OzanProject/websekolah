@extends('layouts.app')

@php
    $schoolName = $profile?->school_name ?: ($globalSchoolName ?? config('app.name', 'Sekolah'));
    $schoolTagline = $profile?->school_tagline ?: ($globalSchoolTagline ?? '');
    $schoolDesc = $profile?->school_description ?: trim("Website Resmi {$schoolName}. {$schoolTagline}");
    $schoolLogo = $profile?->school_logo ? asset('storage/' . $profile->school_logo) : null;
    $sameAs = array_values(array_filter([
        $profile?->social_facebook,
        $profile?->social_instagram,
        $profile?->social_youtube,
    ]));

    $schoolSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'School',
        'name' => $schoolName,
        'description' => $schoolDesc,
        'url' => url('/'),
        'logo' => $schoolLogo,
        'telephone' => $profile?->contact_phone,
        'email' => $profile?->contact_email,
        'address' => $profile?->contact_address ? [
            '@type' => 'PostalAddress',
            'streetAddress' => $profile->contact_address,
            'addressCountry' => 'ID',
        ] : null,
        'sameAs' => !empty($sameAs) ? $sameAs : null,
    ]);

    $websiteSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => $schoolName,
        'url' => url('/'),
    ];

    $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
@endphp

@section('title', __('Beranda'))
@section('og_title', $schoolName . ($schoolTagline ? ' — ' . $schoolTagline : ''))
@section('og_description', Str::limit($schoolDesc, 160))

@push('meta')
    <script type="application/ld+json">{!! json_encode($schoolSchema, $jsonFlags) !!}</script>
    <script type="application/ld+json">{!! json_encode($websiteSchema, $jsonFlags) !!}</script>
@endpush

@section('content')
    <x-home.hero :profile="$profile" />

    <x-home.about :profile="$profile" />
    <x-home.stats :profile="$profile" />
    <x-home.sambutan :profile="$profile" />
    <x-home.programs :programs="$programs" />

    <x-home.news :latestNews="$latestNews" />

    <x-home.agenda :agenda="$agenda" />
    <x-home.gallery :gallery="$gallery" :show-all-button="true" />
    <x-home.video :video="$video" />
    <x-home.facilities :facilities="$facilities" :show-all-button="true" />
    <x-home.extracurriculars :extracurriculars="$extracurriculars" :show-all-button="true" />
    <x-home.testimoni :testimonials="$testimonials" />
    <x-home.contact :profile="$profile" />
@endsection
