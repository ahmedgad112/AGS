<?php

namespace App\Content;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * The rich text of a contract. It is shown as HTML, so only what the editor can produce is kept.
 */
class ContractBody
{
    private const array ELEMENTS = [
        'p', 'br', 'h1', 'h2', 'h3', 'strong', 'em', 'u', 's', 'ul', 'ol', 'li', 'blockquote', 'hr',
        'table', 'colgroup', 'col', 'tbody', 'tr', 'th', 'td', 'div',
    ];

    /** Clean HTML from the editor. Returns null when there are no words in it. */
    public static function clean(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $config = (new HtmlSanitizerConfig)->withMaxInputLength(-1);

        foreach (self::ELEMENTS as $element) {
            $config = $config->allowElement($element);
        }

        $config = $config
            ->allowAttribute('style', ['p', 'h1', 'h2', 'h3'])
            ->allowAttribute('data-page-break', ['div'])
            ->allowAttribute('colspan', ['th', 'td'])
            ->allowAttribute('rowspan', ['th', 'td'])
            ->withAttributeSanitizer(new class implements AttributeSanitizerInterface
            {
                public function getSupportedElements(): ?array
                {
                    return null;
                }

                public function getSupportedAttributes(): array
                {
                    return ['style'];
                }

                // The only style the editor sets is alignment.
                public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
                {
                    return preg_match('/^\s*text-align:\s*(left|right|center|justify);?\s*$/', $value) === 1 ? $value : null;
                }
            });

        $clean = trim((new HtmlSanitizer($config))->sanitize($html));

        return trim(html_entity_decode(strip_tags($clean)), " \t\n\r\0\x0B\u{A0}") === '' ? null : $clean;
    }

    /** Terms saved as plain text before the editor existed become paragraphs. */
    public static function html(string $body): string
    {
        if ($body === '') {
            return '';
        }

        // Cleaned again on the way out: it is rendered as HTML.
        if (str_starts_with(ltrim($body), '<')) {
            return self::clean($body) ?? '';
        }

        return implode('', array_map(
            fn (string $line): string => '<p>'.e($line).'</p>',
            preg_split('/\R/u', $body) ?: [],
        ));
    }
}
