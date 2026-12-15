@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')

@php
    $dashboard_url = route('admin.dashboard');
    $brandProfile = $schoolProfile ?? (\Illuminate\Support\Facades\Schema::hasTable('school_profiles') ? \App\Models\SchoolProfile::first() : null);
    $brandName = $brandProfile?->school_name ?: 'Admin Sekolah';
    $brandLogoUrl = null;
    if (!empty($brandProfile?->school_logo)) {
        $brandLogoUrl = filter_var($brandProfile->school_logo, FILTER_VALIDATE_URL)
            ? $brandProfile->school_logo
            : asset('storage/' . ltrim($brandProfile->school_logo, '/'));
    }
@endphp

<a href="{{ $dashboard_url }}"
    class="{{ $layoutHelper->isLayoutTopnavEnabled() ? 'navbar-brand' : 'brand-link' }} sidebar-brand-modern {{ config('adminlte.classes_brand') }}">

    <span class="sidebar-brand-icon-wrap">
        @if($brandLogoUrl)
            <img src="{{ $brandLogoUrl }}"
                 alt="{{ $brandName }}"
                 class="sidebar-brand-img">
        @else
            <i class="fas fa-graduation-cap text-white"></i>
        @endif
    </span>

    <span class="brand-text sidebar-brand-text-wrap">
        <span class="sidebar-brand-name">{{ $brandName }}</span>
        <span class="sidebar-brand-sub">Panel Administrasi</span>
    </span>
</a>
