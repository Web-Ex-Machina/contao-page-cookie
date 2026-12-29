<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ScopeMatcher;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\Model;
use Contao\StringUtil;
use ContaoPageCookieBundle\Access\AccessManager;
use ContaoPageCookieBundle\Model\TriggerModel;

/**
 * Hides protected articles and content elements, and the forms whose
 * accesses the visitor already has (if the trigger asks for it).
 */
#[AsHook('isVisibleElement')]
final readonly class VisibleElementListener
{
    public function __construct(
        private ContaoFramework $framework,
        private ScopeMatcher $scopeMatcher,
        private TokenChecker $tokenChecker,
        private AccessManager $accessManager,
    ) {
    }

    public function __invoke(Model $element, bool $isVisible): bool
    {
        if (!$isVisible || !$this->scopeMatcher->isFrontendRequest() || $this->tokenChecker->isPreviewMode()) {
            return $isVisible;
        }

        $table = $element::getTable();

        if (\in_array($table, ['tl_article', 'tl_content'], true) && $element->cpc_protected) {
            if (!$this->accessManager->hasAny(StringUtil::deserialize($element->cpc_accesses, true))) {
                return false;
            }
        }

        if (\in_array($table, ['tl_content', 'tl_module'], true) && 'form' === $element->type && $element->form) {
            return !$this->isFormToHide((int) $element->form);
        }

        return true;
    }

    private function isFormToHide(int $formId): bool
    {
        $triggers = $this->framework->getAdapter(TriggerModel::class)->findPublishedByForm($formId);

        foreach ($triggers ?? [] as $trigger) {
            if ($trigger->hideForm && $this->accessManager->hasAll($trigger->getAccessIds())) {
                return true;
            }
        }

        return false;
    }
}
