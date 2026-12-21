<?php

namespace Anonimatrix\PageEditor\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Cleans organizer-authored block HTML before it is rendered to anyone. Keeps the formatting a
 * newsletter uses (tags, inline styles, images, links, _blank targets) and drops scripts, event
 * handlers and dangerous link schemes. The one place that decides what block HTML is safe.
 */
class HtmlSanitizer
{
    protected static ?HTMLPurifier $purifier = null;

    /** Link schemes allowed anywhere a block exposes a URL (href/src). */
    public const SAFE_URL_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    public static function clean(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        return static::purifier()->purify($html);
    }

    /** A URL fit for an href/src, or '#' when its scheme is not one a visitor's browser may follow. */
    public static function safeUrl(?string $url): string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return '#';
        }

        // A relative or anchor/query link carries no scheme and is left as is.
        $scheme = parse_url($url, PHP_URL_SCHEME);

        if ($scheme === null || $scheme === false) {
            return $url;
        }

        return in_array(strtolower($scheme), self::SAFE_URL_SCHEMES, true) ? $url : '#';
    }

    protected static function purifier(): HTMLPurifier
    {
        if (static::$purifier) {
            return static::$purifier;
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.DefinitionImpl', null);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('Attr.EnableID', true);
        $config->set('CSS.AllowTricky', true);
        $config->set('URI.AllowedSchemes', array_fill_keys([...self::SAFE_URL_SCHEMES, 'data'], true));

        return static::$purifier = new HTMLPurifier($config);
    }
}
