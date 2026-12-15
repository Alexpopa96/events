<?php

namespace App\Support;

/**
 * Descriptions written with RichTextEditor, plus the older plain-text ones.
 */
class RichText
{
    /** Safe HTML, ready for v-html. */
    public static function html(?string $text): ?string
    {
        if (blank($text)) {
            return null;
        }

        // Plain text keeps its line breaks.
        if (! preg_match('/<(p|ul|ol)\b/i', $text)) {
            return '<p>'.nl2br(e($text), false).'</p>';
        }

        return clean($text, 'listing_description');
    }

    /** Sanitizes editor HTML before saving; plain text is stored as typed. */
    public static function store(string $text): string
    {
        return preg_match('/<(p|ul|ol)\b/i', $text) ? clean($text, 'listing_description') : $text;
    }

    /**
     * Validation for an editor field: the limit counts the visible text, not the markup.
     */
    public static function rules(int $max): array
    {
        return ['required', 'string', 'max:'.($max * 4), function (string $attribute, mixed $value, \Closure $fail) use ($max) {
            $plain = self::plain(is_string($value) ? $value : '');

            if ($plain === null) {
                $fail('Scrie o descriere.');
            } elseif (mb_strlen($plain) > $max) {
                $fail("Descrierea poate avea cel mult {$max} de caractere.");
            }
        }];
    }

    /** One line of text, for teasers and meta tags. */
    public static function plain(?string $text): ?string
    {
        // A space before each tag keeps paragraphs and list items from gluing together.
        $plain = strip_tags(preg_replace('/<(\/p|\/li|br)\b/i', ' $0', (string) $text));

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($plain, ENT_QUOTES | ENT_HTML5))) ?: null;
    }
}
