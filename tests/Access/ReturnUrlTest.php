<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\Tests\Access;

use ContaoPageCookieBundle\Access\ReturnUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReturnUrlTest extends TestCase
{
    #[DataProvider('urlProvider')]
    public function testSanitize(mixed $url, string|null $expected): void
    {
        $this->assertSame($expected, ReturnUrl::sanitize($url));
    }

    public static function urlProvider(): iterable
    {
        yield 'local path' => ['/offers/white-paper.html', '/offers/white-paper.html'];
        yield 'local path with query' => ['/page.html?a=1', '/page.html?a=1'];
        yield 'absolute URL' => ['https://evil.example/', null];
        yield 'scheme relative' => ['//evil.example/', null];
        yield 'backslash' => ['/\\evil.example', null];
        yield 'relative' => ['page.html', null];
        yield 'control char' => ["/page\r\nLocation: x", null];
        yield 'empty' => ['', null];
        yield 'array' => [['/a'], null];
        yield 'null' => [null, null];
    }
}
