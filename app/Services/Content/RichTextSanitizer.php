<?php

namespace App\Services\Content;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Mandatory server-side HTML sanitization using `symfony/html-sanitizer` (D-17).
 *
 * - Allows only safe formatting elements required by the Tiptap QA editor.
 * - Restricts links strictly to `http`, `https`, and `mailto` (plus relative URLs).
 * - Strips scripts, iframes, objects, SVGs, event handlers, arbitrary CSS, and unsafe schemes.
 * - Backwards-compatible with historical plain-text records via `renderHtml()`.
 */
final class RichTextSanitizer
{
    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->dropElement('script')
            ->dropElement('style')
            ->dropElement('iframe')
            ->dropElement('object')
            ->dropElement('embed')
            ->dropElement('svg')
            ->dropElement('math')
            ->dropElement('img')
            ->dropElement('form')
            ->dropElement('input')
            ->dropElement('button')
            ->dropElement('textarea')
            ->dropElement('select')
            ->dropElement('video')
            ->dropElement('audio')
            ->dropElement('canvas')
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('strong')
            ->allowElement('b')
            ->allowElement('em')
            ->allowElement('i')
            ->allowElement('u')
            ->allowElement('s')
            ->allowElement('del')
            ->allowElement('h1')
            ->allowElement('h2')
            ->allowElement('h3')
            ->allowElement('h4')
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li')
            ->allowElement('blockquote')
            ->allowElement('pre')
            ->allowElement('code')
            ->allowElement('a', ['href', 'title', 'target'])
            ->dropAttribute('style', '*')
            ->dropAttribute('class', '*')
            ->dropAttribute('id', '*');

        $this->sanitizer = new HtmlSanitizer($config);
    }

    /**
     * Sanitize user-submitted HTML before persistence.
     */
    public function sanitize(?string $input): string
    {
        if ($input === null) {
            return '';
        }

        $trimmed = trim($input);
        if ($trimmed === '') {
            return '';
        }

        $clean = trim($this->sanitizer->sanitize($trimmed));

        if ($this->isEmpty($clean)) {
            return '';
        }

        return $clean;
    }

    /**
     * Render stored content safely in Blade `{!! !!}` output.
     * Supports both sanitized HTML and legacy plain-text records.
     */
    public function renderHtml(?string $stored): string
    {
        if ($stored === null || trim($stored) === '') {
            return '';
        }

        if ($this->looksLikeHtml($stored)) {
            return $this->sanitizer->sanitize($stored);
        }

        return nl2br(e($stored), false);
    }

    /**
     * Plain-text check preventing empty Tiptap markup (e.g. `<p><br></p>`) from passing required rules.
     */
    public function isEmpty(?string $html): bool
    {
        if ($html === null) {
            return true;
        }

        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/[\x{00A0}\s]+/u', '', $plain) ?? '';

        return $plain === '';
    }

    private function looksLikeHtml(string $value): bool
    {
        return (bool) preg_match('/<\/?(p|br|strong|b|em|i|u|s|del|h[1-4]|ul|ol|li|blockquote|pre|code|a)\b/i', $value);
    }
}
