<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\Cron;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCronJob;
use Doctrine\DBAL\Connection;

/**
 * Removes the expired e-mail link tokens.
 */
#[AsCronJob('daily')]
final readonly class PurgeTokensCron
{
    public function __construct(private Connection $connection)
    {
    }

    public function __invoke(): void
    {
        $this->connection->executeStatement('DELETE FROM tl_cpc_token WHERE expiresAt < ?', [time()]);
    }
}
