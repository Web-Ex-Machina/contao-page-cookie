<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\Controller;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\PageModel;
use ContaoPageCookieBundle\Access\AccessManager;
use ContaoPageCookieBundle\Access\ReturnUrl;
use ContaoPageCookieBundle\Model\TokenModel;
use ContaoPageCookieBundle\Model\TriggerModel;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Opens the accesses of a "link" trigger (button / link click) or of an
 * e-mail link, then redirects the visitor.
 */
#[Route(defaults: ['_scope' => 'frontend'], methods: ['GET'])]
final readonly class GrantController
{
    public function __construct(
        private ContaoFramework $framework,
        private AccessManager $accessManager,
        private ContentUrlGenerator $urlGenerator,
    ) {
    }

    #[Route('/_cpc/grant/{alias}', name: 'cpc_grant', requirements: ['alias' => '[^/]+'])]
    public function grant(string $alias, Request $request): Response
    {
        $this->framework->initialize();

        $trigger = $this->framework->getAdapter(TriggerModel::class)->findPublishedLinkByAlias($alias);

        if (null === $trigger) {
            throw new NotFoundHttpException('Unknown access trigger');
        }

        $this->accessManager->grant($trigger->getAccessIds());

        return $this->redirect($request, ReturnUrl::sanitize($request->query->get('return')), $trigger);
    }

    #[Route('/_cpc/link/{token}', name: 'cpc_link', requirements: ['token' => '[a-f0-9]{64}'])]
    public function link(string $token, Request $request): Response
    {
        $this->framework->initialize();

        $model = $this->framework->getAdapter(TokenModel::class)->findValidByToken($token);
        $trigger = $model ? $this->framework->getAdapter(TriggerModel::class)->findById((int) $model->pid) : null;

        if (null === $model || null === $trigger || !$trigger->published) {
            throw new NotFoundHttpException('Invalid or expired link');
        }

        $this->accessManager->grant($trigger->getAccessIds());

        if (!$model->usedAt) {
            $model->usedAt = time();
            $model->save();
        }

        return $this->redirect($request, ReturnUrl::sanitize($model->returnUrl), $trigger);
    }

    private function redirect(Request $request, string|null $returnUrl, TriggerModel $trigger): Response
    {
        $url = $request->getSchemeAndHttpHost().($returnUrl ?? ($request->getBasePath() ?: '/'));

        if (null === $returnUrl && $trigger->jumpTo) {
            $page = $this->framework->getAdapter(PageModel::class)->findPublishedById((int) $trigger->jumpTo);

            if (null !== $page) {
                $url = $this->urlGenerator->generate($page, [], UrlGeneratorInterface::ABSOLUTE_URL);
            }
        }

        $response = new RedirectResponse($url);
        $response->setPrivate();
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
