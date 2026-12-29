<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\Tests\Access;

use ContaoPageCookieBundle\Access\AccessCookie;
use PHPUnit\Framework\TestCase;

class AccessCookieTest extends TestCase
{
    public function testRoundTrip(): void
    {
        $cookie = new AccessCookie('secret');
        $grants = [3 => time() + 3600, 12 => time() + 7200];

        $this->assertSame($grants, $cookie->decode($cookie->encode($grants)));
    }

    public function testDropsExpiredGrants(): void
    {
        $cookie = new AccessCookie('secret');
        $value = $cookie->encode([1 => 100, 2 => 300]);

        $this->assertSame([2 => 300], $cookie->decode($value, 200));
    }

    public function testRejectsTamperedPayload(): void
    {
        $cookie = new AccessCookie('secret');
        [, $signature] = explode('.', $cookie->encode([1 => time() + 3600]));
        $forged = rtrim(strtr(base64_encode('{"1":'.(time() + 3600).',"2":'.(time() + 3600).'}'), '+/', '-_'), '=');

        $this->assertSame([], $cookie->decode($forged.'.'.$signature));
    }

    public function testRejectsOtherSecret(): void
    {
        $value = (new AccessCookie('secret'))->encode([1 => time() + 3600]);

        $this->assertSame([], (new AccessCookie('other'))->decode($value));
    }

    public function testRejectsGarbage(): void
    {
        $cookie = new AccessCookie('secret');

        $this->assertSame([], $cookie->decode(null));
        $this->assertSame([], $cookie->decode(''));
        $this->assertSame([], $cookie->decode('abc'));
        $this->assertSame([], $cookie->decode('a.b.c'));
    }
}
