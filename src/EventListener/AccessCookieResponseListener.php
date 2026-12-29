<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\EventListener;

use ContaoPageCookieBundle\Access\AccessCookie;
use ContaoPageCookieBundle\Access\AccessManager;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Writes the pending grants to the signed cookie and keeps the responses that
 * depend on it out of shared caches.
 */
#[AsEventListener]
final readonly class AccessCookieResponseListener
{
    public function __construct(
        private AccessManager $accessManager,
        private AccessCookie $cookie,
    ) {
    }

    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $response = $event->getResponse();

        if ($request->attributes->get(AccessManager::ATTRIBUTE_CHECKED)) {
            $response->setPrivate();
        }

        if ($request->attributes->has(AccessManager::ATTRIBUTE_PENDING) && $grants = $this->accessManager->getGrants()) {
            $response->headers->setCookie(
                Cookie::create($this->cookie->getName())
                    ->withValue($this->cookie->encode($grants))
                    ->withExpires(max($grants))
                    ->withPath($request->getBasePath() ?: '/')
                    ->withSecure($request->isSecure())
                    ->withHttpOnly(true)
                    ->withSameSite(Cookie::SAMESITE_LAX),
            );

            $response->setPrivate();
        }

        if (($url = $request->attributes->get(AccessManager::ATTRIBUTE_RETURN)) && $response->isRedirection()) {
            $response->headers->set('Location', $request->getSchemeAndHttpHost().$url);
        }
    }
}
