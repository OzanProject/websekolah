<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>

    {{-- Base Meta Tags --}}
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Custom Meta Tags --}}
    @yield('meta_tags')

    {{-- Title --}}
    <title>
        @yield('title_prefix', config('adminlte.title_prefix', ''))
        @yield('title', config('adminlte.title', 'AdminLTE 3'))
        @yield('title_postfix', config('adminlte.title_postfix', ''))
    </title>

    {{-- IFrame Preloader Removal Workaround --}}
    <!-- IFrame Preloader Removal Workaround -->
    <style type="text/css">
        body.iframe-mode .preloader {
            display: none !important;
        }
    </style>

    {{-- Custom stylesheets (pre AdminLTE) --}}
    @yield('adminlte_css_pre')

    {{-- Base Stylesheets (depends on Laravel asset bundling tool) --}}
    @if(config('adminlte.enabled_laravel_mix', false))
        <link rel="stylesheet" href="{{ mix(config('adminlte.laravel_mix_css_path', 'css/app.css')) }}">
    @else
        @switch(config('adminlte.laravel_asset_bundling', false))
            @case('mix')
                <link rel="stylesheet" href="{{ mix(config('adminlte.laravel_css_path', 'css/app.css')) }}">
            @break

            @case('vite')
                @vite([config('adminlte.laravel_css_path', 'resources/css/app.css'), config('adminlte.laravel_js_path', 'resources/js/app.js')])
            @break

            @case('vite_js_only')
                @vite(config('adminlte.laravel_js_path', 'resources/js/app.js'))
            @break

            @default
                <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">
                <link rel="stylesheet" href="{{ asset('vendor/overlayScrollbars/css/OverlayScrollbars.min.css') }}">
                <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">

                @if(config('adminlte.google_fonts.allowed', true))
                    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700,300italic,400italic,600italic">
                @endif
        @endswitch
    @endif

    {{-- Extra Configured Plugins Stylesheets --}}
    @include('adminlte::plugins', ['type' => 'css'])

    {{-- Livewire Styles --}}
    @if(config('adminlte.livewire'))
        @if(intval(app()->version()) >= 7)
            @livewireStyles
        @else
            <livewire:styles />
        @endif
    @endif

    {{-- Custom Stylesheets (post AdminLTE) --}}
    @yield('adminlte_css')
    <style>
        /* Modern Slate-Navy Admin Sidebar */
        .sidebar-modern {
            background: linear-gradient(180deg, #0f172a 0%, #131f38 100%) !important;
            color: #cbd5e1;
        }
        .sidebar-modern .sidebar-brand-modern {
            display: flex !important;
            align-items: center;
            gap: 0.7rem;
            padding: 0.85rem 0.9rem !important;
            min-height: 62px;
            height: auto !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
            background: rgba(15, 23, 42, 0.45);
            text-decoration: none;
        }
        .sidebar-modern .sidebar-brand-icon-wrap {
            width: 36px;
            height: 36px;
            min-width: 36px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.95);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 3px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }
        .sidebar-modern .sidebar-brand-icon-wrap i {
            color: #1e3a8a !important;
            font-size: 1.05rem;
        }
        .sidebar-modern .sidebar-brand-img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .sidebar-modern .sidebar-brand-text-wrap {
            display: flex;
            flex-direction: column;
            min-width: 0;
            white-space: normal !important;
            line-height: 1.2;
        }
        .sidebar-modern .sidebar-brand-name {
            color: #f8fafc;
            font-weight: 700;
            font-size: 0.9rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .sidebar-modern .sidebar-brand-sub {
            color: #94a3b8;
            font-size: 0.7rem;
            font-weight: 500;
            margin-top: 2px;
            letter-spacing: 0.02em;
        }

        /* User identity pill inside sidebar */
        .sidebar-user-card {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            margin: 0.85rem 0.5rem 0.4rem;
            padding: 0.6rem 0.7rem;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.07);
        }
        .sidebar-user-avatar {
            width: 34px;
            height: 34px;
            min-width: 34px;
            border-radius: 9px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #ffffff;
            font-size: 0.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            letter-spacing: 0.03em;
        }
        .sidebar-user-meta {
            min-width: 0;
            flex: 1;
        }
        .sidebar-user-name {
            color: #f1f5f9;
            font-size: 0.83rem;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.25;
        }
        .sidebar-user-role {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            color: #94a3b8;
            font-size: 0.71rem;
            line-height: 1.2;
        }
        .sidebar-role-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #22c55e;
            display: inline-block;
        }

        /* Section headers & nav items */
        .sidebar-modern .sidebar-modern-nav .nav-header {
            color: #64748b !important;
            font-size: 0.67rem !important;
            font-weight: 700;
            letter-spacing: 0.08em;
            padding: 1rem 0.9rem 0.35rem !important;
            text-transform: uppercase;
        }
        .sidebar-modern .sidebar-modern-nav .nav-item {
            margin: 1px 0;
        }
        .sidebar-modern .sidebar-modern-nav .nav-link {
            color: #cbd5e1 !important;
            border-radius: 8px !important;
            padding: 0.52rem 0.8rem !important;
            font-size: 0.875rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .sidebar-modern .sidebar-modern-nav .nav-link .nav-icon {
            color: #94a3b8;
            font-size: 0.92rem;
            width: 1.45rem;
            text-align: center;
            margin-right: 0.55rem;
            transition: color 0.15s ease;
        }
        .sidebar-modern .sidebar-modern-nav .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.08) !important;
            color: #ffffff !important;
        }
        .sidebar-modern .sidebar-modern-nav .nav-link:hover .nav-icon {
            color: #e2e8f0;
        }
        .sidebar-modern .sidebar-modern-nav .nav-link.active {
            background: linear-gradient(90deg, rgba(37, 99, 235, 0.92), rgba(29, 78, 216, 0.88)) !important;
            color: #ffffff !important;
            font-weight: 600;
            box-shadow: 0 3px 10px rgba(37, 99, 235, 0.3);
        }
        .sidebar-modern .sidebar-modern-nav .nav-link.active .nav-icon {
            color: #ffffff !important;
        }
        .sidebar-modern .sidebar-modern-nav .nav-link p {
            flex: 1;
            min-width: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 0;
        }
        .sidebar-modern .sidebar-modern-nav .nav-link .badge.right {
            position: static !important;
            margin-left: auto;
            font-size: 0.68rem;
            padding: 0.22em 0.52em;
            border-radius: 999px;
            font-weight: 700;
        }

        /* Slim scrollbar inside sidebar */
        .sidebar-modern .sidebar::-webkit-scrollbar {
            width: 5px;
        }
        .sidebar-modern .sidebar::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.25);
            border-radius: 999px;
        }
        .sidebar-modern .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        /* Collapsed mini-sidebar (desktop) cleanly centers icon & hides labels */
        @media (min-width: 992px) {
            body.sidebar-collapse .main-sidebar.sidebar-modern:not(:hover) .sidebar-brand-modern {
                justify-content: center;
                padding-left: 0.5rem !important;
                padding-right: 0.5rem !important;
            }
            body.sidebar-collapse .main-sidebar.sidebar-modern:not(:hover) .sidebar-brand-text-wrap,
            body.sidebar-collapse .main-sidebar.sidebar-modern:not(:hover) .sidebar-user-meta,
            body.sidebar-collapse .main-sidebar.sidebar-modern:not(:hover) .sidebar-modern-nav .nav-link p,
            body.sidebar-collapse .main-sidebar.sidebar-modern:not(:hover) .sidebar-modern-nav .nav-header {
                display: none !important;
            }
            body.sidebar-collapse .main-sidebar.sidebar-modern:not(:hover) .sidebar-user-card {
                justify-content: center;
                padding: 0.45rem;
                margin-left: 0.35rem;
                margin-right: 0.35rem;
            }
            body.sidebar-collapse .main-sidebar.sidebar-modern:not(:hover) .sidebar-modern-nav .nav-link {
                justify-content: center;
                padding-left: 0.5rem !important;
                padding-right: 0.5rem !important;
            }
            body.sidebar-collapse .main-sidebar.sidebar-modern:not(:hover) .sidebar-modern-nav .nav-link .nav-icon {
                margin-right: 0;
            }
        }
    </style>

    {{-- Favicon --}}
    @php
        $profileFavicon = $schoolProfile ?? (\Illuminate\Support\Facades\Schema::hasTable('school_profiles') ? \App\Models\SchoolProfile::first() : null);
    @endphp
    @if($profileFavicon && $profileFavicon->school_logo)
        <link rel="icon" href="{{ asset('storage/' . $profileFavicon->school_logo) }}">
    @elseif(config('adminlte.use_ico_only'))
        <link rel="shortcut icon" href="{{ asset('favicons/favicon.ico') }}" />
    @elseif(config('adminlte.use_full_favicon'))
        <link rel="shortcut icon" href="{{ asset('favicons/favicon.ico') }}" />
        <link rel="apple-touch-icon" sizes="57x57" href="{{ asset('favicons/apple-icon-57x57.png') }}">
        <link rel="apple-touch-icon" sizes="60x60" href="{{ asset('favicons/apple-icon-60x60.png') }}">
        <link rel="apple-touch-icon" sizes="72x72" href="{{ asset('favicons/apple-icon-72x72.png') }}">
        <link rel="apple-touch-icon" sizes="76x76" href="{{ asset('favicons/apple-icon-76x76.png') }}">
        <link rel="apple-touch-icon" sizes="114x114" href="{{ asset('favicons/apple-icon-114x114.png') }}">
        <link rel="apple-touch-icon" sizes="120x120" href="{{ asset('favicons/apple-icon-120x120.png') }}">
        <link rel="apple-touch-icon" sizes="144x144" href="{{ asset('favicons/apple-icon-144x144.png') }}">
        <link rel="apple-touch-icon" sizes="152x152" href="{{ asset('favicons/apple-icon-152x152.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicons/apple-icon-180x180.png') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicons/favicon-16x16.png') }}">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicons/favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicons/favicon-96x96.png') }}">
        <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicons/android-icon-192x192.png') }}">
        <link rel="manifest" crossorigin="use-credentials" href="{{ asset('favicons/manifest.json') }}">
        <meta name="msapplication-TileColor" content="#ffffff">
        <meta name="msapplication-TileImage" content="{{ asset('favicons/ms-icon-144x144.png') }}">
    @endif

</head>

<body class="@yield('classes_body')" @yield('body_data')>

    {{-- Body Content --}}
    @yield('body')

    {{-- Base Scripts (depends on Laravel asset bundling tool) --}}
    @if(config('adminlte.enabled_laravel_mix', false))
        <script src="{{ mix(config('adminlte.laravel_mix_js_path', 'js/app.js')) }}"></script>
    @else
        @switch(config('adminlte.laravel_asset_bundling', false))
            @case('mix')
                <script src="{{ mix(config('adminlte.laravel_js_path', 'js/app.js')) }}"></script>
            @break

            @case('vite')
            @case('vite_js_only')
            @break

            @default
                <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
                <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
                <script src="{{ asset('vendor/overlayScrollbars/js/jquery.overlayScrollbars.min.js') }}"></script>
                <script src="{{ asset('vendor/adminlte/dist/js/adminlte.min.js') }}"></script>
        @endswitch
    @endif

    {{-- Extra Configured Plugins Scripts --}}
    @include('adminlte::plugins', ['type' => 'js'])

    {{-- Livewire Script --}}
    @if(config('adminlte.livewire'))
        @if(intval(app()->version()) >= 7)
            @livewireScripts
        @else
            <livewire:scripts />
        @endif
    @endif

    {{-- Custom Scripts --}}
    @yield('adminlte_js')

</body>

</html>
