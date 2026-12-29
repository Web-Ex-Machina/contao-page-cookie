<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\Access;

/**
 * Encodes the granted accesses as "payload.signature", signed server side so
 * the visitor cannot forge or extend an access.
 */
final readonly class AccessCookie
{
    public function __construct(
        private string $secret,
        private string $name = 'cpc_access',
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @param array<int, int> $grants access ID => expiry timestamp
     */
    public function encode(array $grants): string
    {
        $payload = self::base64UrlEncode(json_encode((object) $grants, JSON_THROW_ON_ERROR));

        return $payload.'.'.$this->sign($payload);
    }

    /**
     * Returns the valid, unexpired grants; anything tampered with is dropped.
     *
     * @return array<int, int> access ID => expiry timestamp
     */
    public function decode(string|null $value, int|null $now = null): array
    {
        if (null === $value || !str_contains($value, '.')) {
            return [];
        }

        [$payload, $signature] = explode('.', $value, 2);

        if (!hash_equals($this->sign($payload), $signature)) {
            return [];
        }

        $data = json_decode(self::base64UrlDecode($payload), true);

        if (!\is_array($data)) {
            return [];
        }

        $now ??= time();
        $grants = [];

        foreach ($data as $id => $expires) {
            if (is_numeric($id) && \is_int($expires) && $expires > $now) {
                $grants[(int) $id] = $expires;
            }
        }

        return $grants;
    }

    private function sign(string $payload): string
    {
        return self::base64UrlEncode(hash_hmac('sha256', $payload, 'contao_page_cookie'.$this->secret, true));
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        return (string) base64_decode(strtr($data, '-_', '+/'), true);
    }
}
