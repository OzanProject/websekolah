<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Spatie\Translatable\Facades\Translatable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::useTailwind();
        Translatable::fallback(fallbackLocale: 'id', fallbackAny: true);

        config(['adminlte.dashboard_url' => 'admin/dashboard']);

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('school_profiles')) {
                $profile = \App\Models\SchoolProfile::first();
                if ($profile) {
                    if ($profile->school_name) {
                        config(['app.name' => $profile->school_name]);
                        config(['adminlte.title' => $profile->school_name]);
                        config(['adminlte.title_postfix' => ' | ' . $profile->school_name]);
                        config(['adminlte.logo' => '<b>' . $profile->school_name . '</b>']);
                    }
                    if ($profile->school_logo) {
                        config(['adminlte.logo_img' => 'storage/' . $profile->school_logo]);
                    }
                }
            }
        } catch (\Exception $e) {
            // Abaikan jika database/tabel belum ada (misal saat setup awal)
        }

        // Share global profile data lazily (cached once per request across all views)
        $cachedProfile = null;
        $profileResolved = false;

        \Illuminate\Support\Facades\View::composer('*', function ($view) use (&$cachedProfile, &$profileResolved) {
            if (!$profileResolved) {
                $profileResolved = true;
                config(['adminlte.dashboard_url' => 'admin/dashboard']);

        try {
                    if (\Illuminate\Support\Facades\Schema::hasTable('school_profiles')) {
                        $cachedProfile = \App\Models\SchoolProfile::first();
                    }
                } catch (\Exception $e) {
                    $cachedProfile = null;
                }
            }

            if ($cachedProfile) {
                $view->with([
                    'schoolProfile' => $cachedProfile,
                    'globalSchoolName' => $cachedProfile->school_name ?? 'SMP Negeri 4 Kadupandak',
                    'globalSchoolTagline' => $cachedProfile->school_tagline ?? 'Berkarakter, Berprestasi, Berakhlak Mulia',
                ]);
            }
        });
    }
}
