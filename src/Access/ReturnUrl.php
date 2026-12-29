<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\Access;

/**
 * Only keeps local paths, so the "return" parameter cannot be used as an open redirect.
 */
final class ReturnUrl
{
    public const string QUERY_PARAMETER = 'cpc_return';

    public static function sanitize(mixed $url): string|null
    {
        if (!\is_string($url) || '' === $url || \strlen($url) > 2048) {
            return null;
        }

        // A single leading slash, no scheme-relative URL, no backslash tricks
        if ('/' !== $url[0] || str_starts_with($url, '//') || preg_match('/[\\\\\x00-\x1F\x7F]/', $url)) {
            return null;
        }

        return $url;
    }
}
