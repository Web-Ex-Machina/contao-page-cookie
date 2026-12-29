<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\Access;

use Contao\CoreBundle\Framework\ContaoFramework;
use ContaoPageCookieBundle\Model\AccessModel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Reads the accesses of the current visitor and records new grants. The grants
 * are written to the cookie by the AccessCookieResponseListener.
 */
final readonly class AccessManager
{
    public const string ATTRIBUTE_PENDING = '_cpc_pending';

    public const string ATTRIBUTE_CHECKED = '_cpc_checked';

    public const string ATTRIBUTE_RETURN = '_cpc_return';

    public function __construct(
        private RequestStack $requestStack,
        private AccessCookie $cookie,
        private ContaoFramework $framework,
    ) {
    }

    /**
     * @return array<int, int> access ID => expiry timestamp
     */
    public function getGrants(): array
    {
        if (!($request = $this->requestStack->getMainRequest()) instanceof Request) {
            return [];
        }

        $grants = $this->cookie->decode($request->cookies->get($this->cookie->getName()));

        foreach ($request->attributes->get(self::ATTRIBUTE_PENDING, []) as $id => $expires) {
            $grants[$id] = max($expires, $grants[$id] ?? 0);
        }

        return $grants;
    }

    /**
     * @param array<int|string> $accessIds
     */
    public function hasAny(array $accessIds): bool
    {
        $this->markChecked();

        return [] !== array_intersect(array_map(\intval(...), $accessIds), array_keys($this->getGrants()));
    }

    /**
     * @param array<int|string> $accessIds
     */
    public function hasAll(array $accessIds): bool
    {
        $this->markChecked();

        if ([] === $accessIds) {
            return false;
        }

        return [] === array_diff(array_map(\intval(...), $accessIds), array_keys($this->getGrants()));
    }

    /**
     * @param array<int|string> $accessIds
     *
     * @return list<AccessModel> the accesses actually granted
     */
    public function grant(array $accessIds): array
    {
        if (!($request = $this->requestStack->getMainRequest()) instanceof Request) {
            return [];
        }

        $this->framework->initialize();

        $accesses = $this->framework->getAdapter(AccessModel::class)->findMultipleByIds(array_map(\intval(...), $accessIds));

        if (null === $accesses) {
            return [];
        }

        $pending = $request->attributes->get(self::ATTRIBUTE_PENDING, []);
        $granted = [];

        foreach ($accesses as $access) {
            $expires = time() + max(1, (int) $access->duration) * 86400;
            $pending[(int) $access->id] = max($expires, $pending[(int) $access->id] ?? 0);
            $granted[] = $access;
        }

        $request->attributes->set(self::ATTRIBUTE_PENDING, $pending);

        return $granted;
    }

    /**
     * Redirect to this local URL instead of the form target once the current
     * request is done.
     */
    public function setReturnUrl(string $url): void
    {
        $this->requestStack->getMainRequest()?->attributes->set(self::ATTRIBUTE_RETURN, $url);
    }

    public function getReturnUrlFromRequest(Request|null $request = null): string|null
    {
        $request ??= $this->requestStack->getMainRequest();

        return ReturnUrl::sanitize($request?->query->get(ReturnUrl::QUERY_PARAMETER));
    }

    /**
     * The response depends on the cookie, so it must not be shared by a proxy.
     */
    private function markChecked(): void
    {
        $this->requestStack->getMainRequest()?->attributes->set(self::ATTRIBUTE_CHECKED, true);
    }
}
