<?php

namespace App\Support;

/**
 * Serves web-sized copies of product images when they exist.
 *
 * public/images/products/sm/  ~640px wide  (cards, thumbnails, menus)
 * public/images/products/lg/  ~1400px wide (hero, product page)
 *
 * A WebP copy (built by scripts/make-webp.mjs) is served when one exists, as it is
 * about half the size. Use jpg() where a JPEG is needed (social share previews).
 *
 * Falls back to the original file/URL when no resized copy exists
 * (for example images uploaded later through the admin panel).
 */
class Img
{
    public static function sm(?string $pathOrUrl): string
    {
        return self::variant($pathOrUrl, 'sm');
    }

    public static function lg(?string $pathOrUrl): string
    {
        return self::variant($pathOrUrl, 'lg');
    }

    /** The JPEG twin of a WebP URL from sm()/lg(), for link previews. */
    public static function jpg(string $url): string
    {
        return preg_replace('/\.webp$/i', '.jpg', $url);
    }

    protected static function variant(?string $pathOrUrl, string $size): string
    {
        if (! $pathOrUrl) {
            return asset('images/products/placeholder.svg');
        }

        $basename = basename(parse_url($pathOrUrl, PHP_URL_PATH) ?: $pathOrUrl);
        // Accept our own WebP URLs too (e.g. sm() of an lg() URL): their source is the .jpg of the same name
        if (str_ends_with(strtolower($basename), '.webp') && file_exists(public_path('images/products/' . substr($basename, 0, -5) . '.jpg'))) {
            $basename = substr($basename, 0, -5) . '.jpg';
        }

        if (str_ends_with(strtolower($basename), '.jpg') && file_exists(public_path("images/products/{$size}/{$basename}"))) {
            $webp = substr($basename, 0, -4) . '.webp';
            if (file_exists(public_path("images/products/{$size}/{$webp}"))) {
                return asset("images/products/{$size}/{$webp}");
            }
            return asset("images/products/{$size}/{$basename}");
        }

        if (str_starts_with($pathOrUrl, 'http://') || str_starts_with($pathOrUrl, 'https://') || str_starts_with($pathOrUrl, '/')) {
            return $pathOrUrl;
        }

        return asset('images/products/' . $basename);
    }
}
