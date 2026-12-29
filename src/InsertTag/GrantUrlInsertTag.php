<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\InsertTag;

use Contao\CoreBundle\DependencyInjection\Attribute\AsInsertTag;
use Contao\CoreBundle\InsertTag\InsertTagResult;
use Contao\CoreBundle\InsertTag\OutputType;
use Contao\CoreBundle\InsertTag\ResolvedInsertTag;
use Contao\CoreBundle\InsertTag\Resolver\InsertTagResolverNestedResolvedInterface;
use ContaoPageCookieBundle\Access\AccessManager;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * {{cpc_url::<trigger alias>}}: URL of a "link" trigger, for any link or
 * button. It brings the visitor back to the protected page they came from.
 */
#[AsInsertTag('cpc_url')]
final readonly class GrantUrlInsertTag implements InsertTagResolverNestedResolvedInterface
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private AccessManager $accessManager,
    ) {
    }

    public function __invoke(ResolvedInsertTag $insertTag): InsertTagResult
    {
        $parameters = ['alias' => (string) $insertTag->getParameters()->get(0)];

        if ($returnUrl = $this->accessManager->getReturnUrlFromRequest()) {
            $parameters['return'] = $returnUrl;
        }

        return new InsertTagResult($this->urlGenerator->generate('cpc_grant', $parameters), OutputType::url);
    }
}
