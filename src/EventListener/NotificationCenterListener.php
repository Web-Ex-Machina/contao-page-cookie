<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\EventListener;

use ContaoPageCookieBundle\Access\FormTriggerResults;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Terminal42\NotificationCenterBundle\Event\CreateParcelEvent;
use Terminal42\NotificationCenterBundle\Event\GetTokenDefinitionsForNotificationTypeEvent;
use Terminal42\NotificationCenterBundle\NotificationType\FormGeneratorNotificationType;
use Terminal42\NotificationCenterBundle\Parcel\Stamp\FormConfigStamp;
use Terminal42\NotificationCenterBundle\Parcel\Stamp\TokenCollectionStamp;
use Terminal42\NotificationCenterBundle\Token\Definition\Factory\TokenDefinitionFactoryInterface;
use Terminal42\NotificationCenterBundle\Token\Definition\TextTokenDefinition;
use Terminal42\NotificationCenterBundle\Token\Token;

/**
 * Adds to the form notifications:
 *  - ##cpc_link## (first e-mail link) and ##cpc_link_<trigger alias>##
 *  - ##cpc_accesses## (titles of the accesses opened by the submission)
 *
 * Registered only when the Notification Center is installed.
 */
final readonly class NotificationCenterListener
{
    public function __construct(
        private FormTriggerResults $results,
        private TokenDefinitionFactoryInterface $tokenDefinitionFactory,
    ) {
    }

    #[AsEventListener]
    public function onGetTokenDefinitions(GetTokenDefinitionsForNotificationTypeEvent $event): void
    {
        if (FormGeneratorNotificationType::NAME !== $event->getNotificationType()->getName()) {
            return;
        }

        foreach (['cpc_link', 'cpc_link_*', 'cpc_accesses'] as $token) {
            $event->addTokenDefinition($this->tokenDefinitionFactory->create(TextTokenDefinition::class, $token, 'cpc.'.$token));
        }
    }

    #[AsEventListener]
    public function onCreateParcel(CreateParcelEvent $event): void
    {
        $parcel = $event->getParcel();

        if (!$parcel->hasStamp(TokenCollectionStamp::class) || !$parcel->hasStamp(FormConfigStamp::class)) {
            return;
        }

        $formId = $parcel->getStamp(FormConfigStamp::class)->formConfig->getId();
        $tokens = $parcel->getStamp(TokenCollectionStamp::class)->tokenCollection;
        $links = $this->results->getLinks($formId);

        if ([] !== $links) {
            $tokens->addToken($this->createToken('cpc_link', reset($links)));
        }

        foreach ($links as $alias => $url) {
            $tokens->addToken($this->createToken('cpc_link_'.$alias, $url));
        }

        $tokens->addToken($this->createToken('cpc_accesses', implode(', ', $this->results->getAccesses($formId))));
    }

    private function createToken(string $name, string $value): Token
    {
        return $this->tokenDefinitionFactory
            ->create(TextTokenDefinition::class, $name, 'cpc.'.$name)
            ->createToken($name, $value)
        ;
    }
}
