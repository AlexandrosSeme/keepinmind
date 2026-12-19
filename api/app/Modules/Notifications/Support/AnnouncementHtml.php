<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/** Allowlist sanitizer for announcement rich text shown in the member portal. */
final class AnnouncementHtml
{
    /** @var list<string> */
    private const TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'a', 'h2', 'h3', 'div'];

    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        if (! preg_match('/<[^>]+>/', $html)) {
            return self::plainText($html);
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="km-announcement-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('km-announcement-root');
        if (! $root instanceof DOMElement) {
            return self::plainText(strip_tags($html));
        }

        self::scrub($root);
        self::normalizeText($root);

        if (! self::hasElements($root)) {
            return self::plainText($root->textContent ?? '');
        }

        $clean = '';
        foreach ($root->childNodes as $child) {
            $clean .= $document->saveHTML($child);
        }

        return trim(str_replace('&nbsp;', ' ', $clean));
    }

    private static function plainText(string $value): string
    {
        return trim(self::decodeText($value));
    }

    private static function decodeText(string $value): string
    {
        $text = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return str_replace("\u{00A0}", ' ', $text);
    }

    private static function hasElements(DOMNode $node): bool
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement) {
                return true;
            }
        }

        return false;
    }

    private static function normalizeText(DOMNode $node): void
    {
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $child->nodeValue = self::decodeText($child->nodeValue ?? '');
                continue;
            }
            self::normalizeText($child);
        }
    }

    public static function plain(string $html): string
    {
        $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>', '</li>'], "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/[ \t]+\n/", "\n", $text) ?? $text);
    }

    private static function scrub(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                self::promoteStyled($child);
                $tag = strtolower($child->tagName);
                if (! in_array($tag, self::TAGS, true)) {
                    self::unwrap($child);
                    continue;
                }

                $href = $tag === 'a' ? self::safeHref($child->getAttribute('href')) : null;
                while ($child->attributes->length > 0) {
                    $child->removeAttribute($child->attributes->item(0)?->name ?? '');
                }
                if ($tag === 'a') {
                    if ($href === null) {
                        self::unwrap($child);
                        continue;
                    }
                    $child->setAttribute('href', $href);
                    $child->setAttribute('target', '_blank');
                    $child->setAttribute('rel', 'noopener noreferrer');
                }

                self::scrub($child);
                continue;
            }

            if ($child->nodeType === XML_COMMENT_NODE) {
                $child->parentNode?->removeChild($child);
            }
        }
    }

    private static function promoteStyled(DOMElement $element): void
    {
        $tag = strtolower($element->tagName);
        if ($tag !== 'span' && $tag !== 'font') {
            return;
        }

        $style = strtolower($element->getAttribute('style'));
        $bold = preg_match('/font-weight\s*:\s*(bold|bolder|[6-9]00)/', $style) === 1;
        $italic = preg_match('/font-style\s*:\s*italic/', $style) === 1;
        $underline = preg_match('/text-decoration(?:-line)?\s*:[^;]*underline/', $style) === 1;
        $document = $element->ownerDocument;
        if ($document === null) {
            return;
        }

        $wrap = static function (string $name) use ($element, $document): void {
            $node = $document->createElement($name);
            while ($element->firstChild) {
                $node->appendChild($element->firstChild);
            }
            $element->appendChild($node);
        };

        if ($underline) {
            $wrap('u');
        }
        if ($italic) {
            $wrap('em');
        }
        if ($bold) {
            $wrap('strong');
        }
    }

    private static function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;
        if ($parent === null) {
            return;
        }

        self::scrub($element);
        while ($element->firstChild) {
            $parent->insertBefore($element->firstChild, $element);
        }
        $parent->removeChild($element);
    }

    private static function safeHref(string $href): ?string
    {
        $href = trim($href);
        if ($href === '') {
            return null;
        }

        if (preg_match('/^(https?:\/\/|mailto:)/i', $href) === 1) {
            return $href;
        }

        return null;
    }
}
