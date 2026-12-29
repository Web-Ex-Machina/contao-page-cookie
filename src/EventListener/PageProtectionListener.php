<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\EventListener;

use Contao\CoreBundle\Exception\AccessDeniedException;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Routing\ScopeMatcher;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\PageModel;
use Contao\StringUtil;
use ContaoPageCookieBundle\Access\AccessManager;
use ContaoPageCookieBundle\Access\ReturnUrl;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Checks the page accesses on the request, so it works with every page type
 * and layout (legacy or Twig). The priority must be lower than the Contao
 * PageAccessListener (7), which loads the page details.
 */
#[AsEventListener(priority: 6)]
final readonly class PageProtectionListener
{
    public function __construct(
        private ContaoFramework $framework,
        private ScopeMatcher $scopeMatcher,
        private TokenChecker $tokenChecker,
        private AccessManager $accessManager,
        private ContentUrlGenerator $urlGenerator,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$this->scopeMatcher->isFrontendMainRequest($event)) {
            return;
        }

        $request = $event->getRequest();
        $page = $request->attributes->get('pageModel');

        if (!$page instanceof PageModel || $this->tokenChecker->isPreviewMode()) {
            return;
        }

        if (!($protector = $this->findProtectingPage($page)) instanceof PageModel) {
            return;
        }

        if ($this->accessManager->hasAny(StringUtil::deserialize($protector->cpc_accesses, true))) {
            return;
        }

        if (($target = $this->findRedirectPage($protector)) instanceof PageModel) {
            $url = $this->urlGenerator->generate(
                $target,
                [ReturnUrl::QUERY_PARAMETER => $request->getRequestUri()],
                UrlGeneratorInterface::ABSOLUTE_URL,
            );

            $response = new RedirectResponse($url);
            $response->setPrivate();
            $event->setResponse($response);

            return;
        }

        throw new AccessDeniedException(\sprintf('Page ID %s requires an access granted by Contao Page Cookie', $page->id));
    }

    /**
     * The closest page of the trail (current page included) that is protected.
     */
    private function findProtectingPage(PageModel $page): PageModel|null
    {
        $adapter = $this->framework->getAdapter(PageModel::class);

        foreach (array_reverse(array_map(\intval(...), $page->trail ?? [$page->id])) as $id) {
            $current = $id === (int) $page->id ? $page : $adapter->findById($id);

            if ($current?->cpc_protected) {
                return $current;
            }
        }

        return null;
    }

    /**
     * The redirect page must not be inside the protected tree (endless loop).
     */
    private function findRedirectPage(PageModel $protector): PageModel|null
    {
        if (!$protector->cpc_redirect) {
            return null;
        }

        $target = $this->framework->getAdapter(PageModel::class)->findPublishedById((int) $protector->cpc_redirect);

        if (null === $target) {
            return null;
        }

        $target->loadDetails();

        if (\in_array((int) $protector->id, array_map(\intval(...), $target->trail ?? []), true)) {
            return null;
        }

        return $target;
    }
}
