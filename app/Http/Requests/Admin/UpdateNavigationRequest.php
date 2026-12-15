<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNavigationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $safeUrlRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null || trim((string) $value) === '') {
                return;
            }
            if (!self::isSafeUrl((string) $value)) {
                $fail('URL tidak valid atau menggunakan skema yang tidak diizinkan (gunakan /, #, https://, http://, mailto:, atau tel:).');
            }
        };

        return [
            'nav_title' => ['nullable', 'array'],
            'nav_title.*' => ['nullable', 'string', 'max:100'],
            'nav_url' => ['nullable', 'array'],
            'nav_url.*' => ['nullable', 'string', 'max:500', $safeUrlRule],

            'link_title' => ['nullable', 'array'],
            'link_title.*' => ['nullable', 'string', 'max:100'],
            'link_url' => ['nullable', 'array'],
            'link_url.*' => ['nullable', 'string', 'max:500', $safeUrlRule],

            'header_navigations_json' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || trim((string) $value) === '') {
                        return;
                    }

                    $decoded = json_decode((string) $value, true);
                    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                        $fail('Format JSON navigasi menu atas tidak valid.');
                        return;
                    }

                    foreach ($decoded as $menuIndex => $menu) {
                        if (!is_array($menu)) {
                            continue;
                        }

                        $isDropdown = !empty($menu['is_dropdown']);
                        $url = trim((string) ($menu['url'] ?? ''));

                        if (!$isDropdown && $url !== '' && !self::isSafeUrl($url)) {
                            $fail('URL pada Menu Utama #' . ($menuIndex + 1) . ' menggunakan skema yang tidak aman.');
                            return;
                        }

                        if ($isDropdown && isset($menu['children']) && is_array($menu['children'])) {
                            foreach ($menu['children'] as $childIndex => $child) {
                                $childUrl = trim((string) ($child['url'] ?? ''));
                                if ($childUrl !== '' && !self::isSafeUrl($childUrl)) {
                                    $fail('URL pada Sub-Menu #' . ($childIndex + 1) . ' di Menu #' . ($menuIndex + 1) . ' menggunakan skema yang tidak aman.');
                                    return;
                                }
                            }
                        }
                    }
                },
            ],
        ];
    }

    public static function isSafeUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true);
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    public function sanitizedHeaderNavigations(): ?array
    {
        $raw = $this->input('header_navigations_json');
        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        $clean = [];
        foreach ($decoded as $menu) {
            if (!is_array($menu)) {
                continue;
            }

            $title = trim((string) ($menu['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $isDropdown = !empty($menu['is_dropdown']);

            if ($isDropdown) {
                $children = [];
                if (isset($menu['children']) && is_array($menu['children'])) {
                    foreach ($menu['children'] as $child) {
                        if (!is_array($child)) {
                            continue;
                        }
                        $childTitle = trim((string) ($child['title'] ?? ''));
                        $childUrl = trim((string) ($child['url'] ?? ''));
                        if ($childTitle !== '' && $childUrl !== '' && self::isSafeUrl($childUrl)) {
                            $children[] = [
                                'title' => $childTitle,
                                'url' => $childUrl,
                            ];
                        }
                    }
                }

                if (!empty($children)) {
                    $clean[] = [
                        'title' => $title,
                        'url' => '',
                        'is_dropdown' => true,
                        'children' => $children,
                    ];
                }
            } else {
                $url = trim((string) ($menu['url'] ?? ''));
                if ($url !== '' && self::isSafeUrl($url)) {
                    $clean[] = [
                        'title' => $title,
                        'url' => $url,
                        'is_dropdown' => false,
                        'children' => [],
                    ];
                }
            }
        }

        return empty($clean) ? null : $clean;
    }

    /**
     * @return array<int, array{title: string, url: string}>|null
     */
    public function sanitizedFooterNavigations(): ?array
    {
        return $this->sanitizeLinkPairs($this->input('nav_title', []), $this->input('nav_url', []));
    }

    /**
     * @return array<int, array{title: string, url: string}>|null
     */
    public function sanitizedFooterRelatedLinks(): ?array
    {
        return $this->sanitizeLinkPairs($this->input('link_title', []), $this->input('link_url', []));
    }

    /**
     * @param  mixed  $titles
     * @param  mixed  $urls
     * @return array<int, array{title: string, url: string}>|null
     */
    private function sanitizeLinkPairs(mixed $titles, mixed $urls): ?array
    {
        if (!is_array($titles) || !is_array($urls)) {
            return null;
        }

        $items = [];
        foreach ($titles as $index => $rawTitle) {
            $title = trim((string) $rawTitle);
            $url = trim((string) ($urls[$index] ?? ''));
            if ($title !== '' && $url !== '' && self::isSafeUrl($url)) {
                $items[] = [
                    'title' => $title,
                    'url' => $url,
                ];
            }
        }

        return empty($items) ? null : $items;
    }
}
