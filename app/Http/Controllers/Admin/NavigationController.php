<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateNavigationRequest;
use App\Models\Page;
use App\Models\SchoolProfile;

class NavigationController extends Controller
{
    public function edit()
    {
        $profile = $this->getOrCreateProfile();
        $quickLinks = $this->buildQuickLinks($profile);

        return view('admin.navigations.edit', compact('profile', 'quickLinks'));
    }

    public function update(UpdateNavigationRequest $request)
    {
        $profile = $this->getOrCreateProfile();

        $profile->update([
            'header_navigations' => $request->sanitizedHeaderNavigations(),
            'footer_navigations' => $request->sanitizedFooterNavigations(),
            'footer_related_links' => $request->sanitizedFooterRelatedLinks(),
        ]);

        return redirect()->route('admin.navigations.edit')->with('success', 'Pengaturan navigasi berhasil diperbarui.');
    }

    private function getOrCreateProfile(): SchoolProfile
    {
        return SchoolProfile::first() ?? SchoolProfile::create([
            'stat_student' => 0,
            'stat_teacher' => 0,
            'stat_class' => 0,
            'stat_achievement' => 0,
        ]);
    }

    /**
     * Build quick-pick links from standard school routes + active custom pages.
     *
     * @return array<int, array{group: string, title: string, url: string}>
     */
    private function buildQuickLinks(SchoolProfile $profile): array
    {
        $ppdbSlug = $profile->ppdb_slug ?: 'pendaftaran';

        $links = [
            ['group' => 'Halaman Utama', 'title' => 'Beranda', 'url' => '/'],
            ['group' => 'Halaman Utama', 'title' => 'Profil Sekolah', 'url' => '/profil'],
            ['group' => 'Halaman Utama', 'title' => 'Program Unggulan', 'url' => '/program'],
            ['group' => 'Halaman Utama', 'title' => 'Fasilitas', 'url' => '/fasilitas'],
            ['group' => 'Halaman Utama', 'title' => 'Ekstrakurikuler', 'url' => '/ekstrakurikuler'],
            ['group' => 'Halaman Utama', 'title' => 'Berita', 'url' => '/berita'],
            ['group' => 'Halaman Utama', 'title' => 'Galeri', 'url' => '/galeri'],
            ['group' => 'Halaman Utama', 'title' => 'Agenda', 'url' => '/agenda'],
            ['group' => 'Halaman Utama', 'title' => 'Pusat Unduhan', 'url' => '/unduhan'],
            ['group' => 'Halaman Utama', 'title' => 'Kontak', 'url' => '/kontak'],
            ['group' => 'Halaman Utama', 'title' => 'Pendaftaran PPDB', 'url' => '/' . ltrim($ppdbSlug, '/')],
            ['group' => 'Anchor Beranda', 'title' => 'Seksi Visi & Misi', 'url' => '/#about'],
            ['group' => 'Anchor Beranda', 'title' => 'Seksi Sambutan Kepsek', 'url' => '/#sambutan'],
            ['group' => 'Anchor Beranda', 'title' => 'Seksi Program', 'url' => '/#programs'],
            ['group' => 'Anchor Beranda', 'title' => 'Seksi Kontak', 'url' => '/#contact'],
        ];

        $customPages = Page::where('is_active', true)->orderBy('title')->get(['title', 'slug']);
        foreach ($customPages as $page) {
            $links[] = [
                'group' => 'Halaman Kustom',
                'title' => $page->title,
                'url' => '/halaman/' . $page->slug,
            ];
        }

        return $links;
    }
}
