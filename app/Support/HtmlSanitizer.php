<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'hr',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins', 'mark', 'small', 'sub', 'sup',
        'ul', 'ol', 'li',
        'blockquote', 'pre', 'code',
        'a', 'img', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption',
        'div', 'span',
        'video', 'audio', 'source', 'iframe',
    ];

    private const STRIP_WITH_CONTENT_TAGS = [
        'script', 'style', 'noscript', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea', 'select',
    ];

    private const ALLOWED_ATTRIBUTES = [
        '*' => ['class', 'title', 'dir', 'lang'],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'td' => ['colspan', 'rowspan'],
        'video' => ['src', 'controls', 'width', 'height', 'poster'],
        'audio' => ['src', 'controls'],
        'source' => ['src', 'type'],
        'iframe' => ['src', 'width', 'height', 'title', 'allow', 'allowfullscreen', 'frameborder'],
    ];

    private const ALLOWED_IFRAME_HOSTS = [
        'www.youtube.com',
        'youtube.com',
        'www.youtube-nocookie.com',
        'player.vimeo.com',
        'www.google.com',
        'maps.google.com',
        'www.openstreetmap.org',
    ];

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Convert plain text (without HTML block tags) into clean paragraphs
        if (!preg_match('/<\s*(p|div|ul|ol|li|h[1-6]|table|blockquote|br|img|iframe|figure|pre)\b/i', $html)) {
            $paragraphs = preg_split('/\R{2,}/u', trim($html)) ?: [];
            return collect($paragraphs)
                ->map(fn (string $p) => '<p>' . nl2br(e(trim($p)), false) . '</p>')
                ->implode("\n");
        }

        $previousState = libxml_use_internal_errors(true);

        $doc = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><body><div id="__sanitizer_root__">' . $html . '</div></body></html>';
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $root = $doc->getElementById('__sanitizer_root__');
        if (!$root) {
            libxml_clear_errors();
            libxml_use_internal_errors($previousState);
            return e($html);
        }

        self::sanitizeChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $doc->saveHTML($child);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previousState);

        return trim($output);
    }

    private static function sanitizeChildren(DOMNode $parent): void
    {
        // Iterate backwards so removals/unwraps do not skip siblings
        for ($i = $parent->childNodes->length - 1; $i >= 0; $i--) {
            $node = $parent->childNodes->item($i);
            if (!$node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);

            if (in_array($tag, self::STRIP_WITH_CONTENT_TAGS, true)) {
                $parent->removeChild($node);
                continue;
            }

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                // Unwrap disallowed tag but preserve safe inner text/children
                self::sanitizeChildren($node);
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            if ($tag === 'iframe' && !self::isAllowedIframe($node)) {
                $parent->removeChild($node);
                continue;
            }

            self::sanitizeAttributes($node, $tag);
            self::sanitizeChildren($node);
        }
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowed = array_merge(
            self::ALLOWED_ATTRIBUTES['*'] ?? [],
            self::ALLOWED_ATTRIBUTES[$tag] ?? []
        );

        $toRemove = [];
        foreach ($element->attributes as $attr) {
            $attrName = strtolower($attr->name);
            $attrValue = trim($attr->value);

            if (str_starts_with($attrName, 'on') || !in_array($attrName, $allowed, true)) {
                $toRemove[] = $attr->name;
                continue;
            }

            if (in_array($attrName, ['href', 'src'], true) && !self::isSafeUrl($attrValue)) {
                $toRemove[] = $attr->name;
            }
        }

        foreach ($toRemove as $name) {
            $element->removeAttribute($name);
        }

        if ($tag === 'a' && strtolower($element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function isSafeUrl(string $url): bool
    {
        if ($url === '' || str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true);
    }

    private static function isAllowedIframe(DOMElement $iframe): bool
    {
        $src = trim($iframe->getAttribute('src'));
        if (!self::isSafeUrl($src)) {
            return false;
        }

        $host = strtolower((string) parse_url($src, PHP_URL_HOST));
        return in_array($host, self::ALLOWED_IFRAME_HOSTS, true);
    }
}
