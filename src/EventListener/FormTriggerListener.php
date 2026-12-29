<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\Form;
use ContaoPageCookieBundle\Access\AccessManager;
use ContaoPageCookieBundle\Access\FormTriggerResults;
use ContaoPageCookieBundle\Access\TokenIssuer;
use ContaoPageCookieBundle\Model\TriggerModel;

/**
 * Runs the "form" and "email_link" triggers of a submitted form. The priority
 * must be higher than the Notification Center one, which reads the results.
 */
#[AsHook('processFormData', priority: 100)]
final readonly class FormTriggerListener
{
    public function __construct(
        private ContaoFramework $framework,
        private AccessManager $accessManager,
        private TokenIssuer $tokenIssuer,
        private FormTriggerResults $results,
    ) {
    }

    /**
     * @param array<string, mixed>      $submittedData
     * @param array<string, mixed>      $formData
     * @param array<string, mixed>|null $files
     * @param array<string, mixed>      $labels
     */
    public function __invoke(array $submittedData, array $formData, array|null $files, array $labels, Form $form): void
    {
        $formId = (int) $form->id;
        $triggers = $this->framework->getAdapter(TriggerModel::class)->findPublishedByForm($formId);

        if (null === $triggers) {
            return;
        }

        $returnUrl = $this->accessManager->getReturnUrlFromRequest();
        $hasGranted = false;

        foreach ($triggers as $trigger) {
            if (TriggerModel::TYPE_EMAIL_LINK === $trigger->type) {
                $this->results->addLink($formId, (string) $trigger->alias, $this->tokenIssuer->issue($trigger, $returnUrl));

                continue;
            }

            foreach ($this->accessManager->grant($trigger->getAccessIds()) as $access) {
                $this->results->addAccess($formId, (string) $access->title);
                $hasGranted = true;
            }
        }

        // Send the visitor back to the protected page they came from
        if ($hasGranted && null !== $returnUrl) {
            $this->accessManager->setReturnUrl($returnUrl);
        }
    }
}
