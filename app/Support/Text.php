<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Formats plain-text descriptions typed in the admin panel.
 * A blank line starts a new paragraph, a single line break stays a line break,
 * and lines that start with "- " become a bulleted list.
 */
class Text
{
    public static function paragraphs(?string $text, string $pClass = 'mb-3 last:mb-0', string $ulClass = 'list-disc pl-5 space-y-1 mb-3 last:mb-0'): HtmlString
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $text));
        if ($text === '') {
            return new HtmlString('');
        }

        $html = '';
        foreach (preg_split('/\n\s*\n/', $text) as $block) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), fn ($l) => $l !== ''));
            $buffer = [];
            $items = [];
            $flushText = function () use (&$buffer, &$html, $pClass) {
                if ($buffer) {
                    $html .= '<p class="' . $pClass . '">' . implode('<br>', array_map('e', $buffer)) . '</p>';
                    $buffer = [];
                }
            };
            $flushList = function () use (&$items, &$html, $ulClass) {
                if ($items) {
                    $html .= '<ul class="' . $ulClass . '">' . implode('', array_map(fn ($i) => '<li>' . e($i) . '</li>', $items)) . '</ul>';
                    $items = [];
                }
            };
            foreach ($lines as $line) {
                if (preg_match('/^[-*•]\s+(.*)$/u', $line, $m)) {
                    $flushText();
                    $items[] = $m[1];
                } else {
                    $flushList();
                    $buffer[] = $line;
                }
            }
            $flushText();
            $flushList();
        }

        return new HtmlString($html);
    }

    /** One-line version for cards, previews and meta tags. */
    public static function plain(?string $text): string
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text)), fn ($l) => $l !== ''));
        $out = '';
        $prevWasItem = false;
        foreach ($lines as $line) {
            $isItem = (bool) preg_match('/^[-*•]\s+(.*)$/u', $line, $m);
            $piece = $isItem ? $m[1] : $line;
            if ($out === '') {
                $sep = '';
            } elseif ($isItem && $prevWasItem) {
                $sep = ', ';
            } else {
                $sep = preg_match('/[.!?:;,]$/u', $out) ? ' ' : '. ';
            }
            $out .= $sep . $piece;
            $prevWasItem = $isItem;
        }

        return trim(preg_replace('/\s+/', ' ', $out));
    }
}
