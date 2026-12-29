<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\Access;

use Symfony\Contracts\Service\ResetInterface;

/**
 * Keeps what the triggers of a submitted form produced, so the Notification
 * Center can turn it into ##cpc_*## tokens.
 */
final class FormTriggerResults implements ResetInterface
{
    /**
     * @var array<int, array{links: array<string, string>, accesses: list<string>}>
     */
    private array $results = [];

    public function addLink(int $formId, string $triggerAlias, string $url): void
    {
        $this->results[$formId]['links'][$triggerAlias] = $url;
        $this->results[$formId]['accesses'] ??= [];
    }

    public function addAccess(int $formId, string $title): void
    {
        $this->results[$formId]['links'] ??= [];
        $this->results[$formId]['accesses'][] = $title;
    }

    /**
     * @return array<string, string> trigger alias => URL
     */
    public function getLinks(int $formId): array
    {
        return $this->results[$formId]['links'] ?? [];
    }

    /**
     * @return list<string>
     */
    public function getAccesses(int $formId): array
    {
        return $this->results[$formId]['accesses'] ?? [];
    }

    public function reset(): void
    {
        $this->results = [];
    }
}
