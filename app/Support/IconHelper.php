<?php

namespace App\Support;

class IconHelper
{
    private const FA_TO_LUCIDE = [
        'fa-star' => 'star',
        'fa-book' => 'book-open',
        'fa-book-open' => 'book-open',
        'fa-graduation-cap' => 'graduation-cap',
        'fa-flask' => 'flask-conical',
        'fa-laptop' => 'laptop',
        'fa-desktop' => 'monitor',
        'fa-building' => 'building-2',
        'fa-mosque' => 'landmark',
        'fa-futbol' => 'trophy',
        'fa-trophy' => 'trophy',
        'fa-music' => 'music',
        'fa-palette' => 'palette',
        'fa-globe' => 'globe',
        'fa-language' => 'languages',
        'fa-users' => 'users',
        'fa-heart' => 'heart',
        'fa-shield' => 'shield',
        'fa-camera' => 'camera',
        'fa-microscope' => 'microscope',
        'fa-running' => 'activity',
        'fa-award' => 'award',
        'fa-robot' => 'cpu',
    ];

    /**
     * Curated Lucide icon options for school programs & features.
     *
     * @return array<string, string>
     */
    public static function programIconOptions(): array
    {
        return [
            'book-open' => 'Buku Terbuka (Keagamaan / Literasi)',
            'book-marked' => 'Buku Bertanda (Kurikulum)',
            'languages' => 'Bahasa / Bilingual',
            'graduation-cap' => 'Topi Toga / Akademik',
            'flask-conical' => 'Laboratorium / Sains',
            'cpu' => 'Teknologi / Robotik',
            'laptop' => 'Laptop / Komputer',
            'monitor' => 'Komputer / Multimedia',
            'trophy' => 'Piala / Prestasi',
            'award' => 'Penghargaan / Beasiswa',
            'star' => 'Bintang / Unggulan',
            'tent' => 'Pramuka / Kepanduan',
            'activity' => 'Aktivitas / Olahraga',
            'music' => 'Musik / Seni',
            'palette' => 'Seni Rupa / Kreativitas',
            'heart' => 'Kesehatan / Karakter',
            'globe' => 'Global / Lingkungan',
            'users' => 'Komunitas / Organisasi',
            'building-2' => 'Gedung / Sarana',
        ];
    }

    /**
     * Normalize an icon string to a clean Lucide slug (without "lucide-" prefix).
     */
    public static function lucideSlug(?string $icon, string $default = 'book-open'): string
    {
        return substr(self::lucide($icon, $default), strlen('lucide-'));
    }

    /**
     * Resolve a Lucide component name safely (supports legacy FontAwesome class strings).
     */
    public static function lucide(?string $icon, string $default = 'book-open'): string
    {
        $icon = trim((string) $icon);
        if ($icon === '') {
            return 'lucide-' . $default;
        }

        if (str_contains($icon, 'fa-')) {
            foreach (self::FA_TO_LUCIDE as $fa => $lucide) {
                if (str_contains($icon, $fa)) {
                    return 'lucide-' . $lucide;
                }
            }
            return 'lucide-' . $default;
        }

        $clean = preg_replace('/^lucide-/', '', $icon);
        if (!preg_match('/^[a-z0-9-]+$/', $clean)) {
            return 'lucide-' . $default;
        }

        return 'lucide-' . $clean;
    }
}
