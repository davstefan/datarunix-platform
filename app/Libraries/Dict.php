<?php

namespace App\Libraries;

/**
 * A dictionary text (table `dictionaries`) with {placeholders} filled in, from anywhere: admin, site, cron, PDF.
 *
 * - t():   in the language of the page when l() is loaded (the admin user's language), else Romanian;
 * - doc(): always in the language of a document (invoices and proformas are issued in Romanian).
 * Values are inserted as they are: escape them where the text goes into HTML.
 */
class Dict
{
    public static function t(string $key, array $vars = []): string
    {
        $text = function_exists('l') ? (string)l($key) : DocumentPdf::text($key, 'ro');
        return self::fill($text, $vars);
    }

    public static function doc(string $key, array $vars = [], string $lang = 'ro'): string
    {
        return self::fill(DocumentPdf::text($key, $lang), $vars);
    }

    private static function fill(string $text, array $vars): string
    {
        $map = [];
        foreach ($vars as $k => $v) {
            $map['{' . $k . '}'] = (string)$v;
        }
        return strtr($text, $map);
    }
}
