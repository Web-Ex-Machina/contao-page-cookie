<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\Access;

use Contao\CoreBundle\Framework\ContaoFramework;
use ContaoPageCookieBundle\Model\TokenModel;
use ContaoPageCookieBundle\Model\TriggerModel;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class TokenIssuer
{
    public function __construct(
        private ContaoFramework $framework,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /**
     * Stores a new token and returns the absolute URL to put in the e-mail.
     */
    public function issue(TriggerModel $trigger, string|null $returnUrl = null): string
    {
        $this->framework->initialize();

        $token = bin2hex(random_bytes(32));

        $model = $this->framework->createInstance(TokenModel::class);
        $model->pid = (int) $trigger->id;
        $model->tstamp = time();
        $model->createdAt = time();
        $model->expiresAt = time() + max(1, (int) $trigger->tokenLifetime) * 86400;
        $model->token = TokenModel::hash($token);
        $model->returnUrl = (string) $returnUrl;
        $model->save();

        return $this->urlGenerator->generate('cpc_link', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);
    }
}
