<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\Connection;

/**
 * Converts the 1.x settings (one cookie per form, cookie name on pages) into
 * accesses and triggers. The old columns are left in place until the database
 * update is run with deletions.
 */
final class Version200Migration extends AbstractMigration
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function getName(): string
    {
        return 'Contao Page Cookie 2.0: forms and pages to accesses and triggers';
    }

    public function shouldRun(): bool
    {
        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tablesExist(['tl_form', 'tl_page', 'tl_cpc_access', 'tl_cpc_trigger'])) {
            return false;
        }

        $formColumns = array_keys(array_change_key_case($schemaManager->listTableColumns('tl_form')));
        $pageColumns = array_keys(array_change_key_case($schemaManager->listTableColumns('tl_page')));

        if (array_diff(['cpc_generatecookie', 'cpc_cookiename', 'cpc_cookieduration', 'cpc_generatewhen'], $formColumns)) {
            return false;
        }

        if (array_diff(['cpc_protected', 'cpc_cookiename', 'cpc_accesses'], $pageColumns)) {
            return false;
        }

        return (bool) $this->connection->fetchOne(
            "SELECT COUNT(*) FROM tl_form f WHERE f.cpc_generateCookie = '1' AND f.cpc_cookieName != ''
             AND NOT EXISTS (SELECT 1 FROM tl_cpc_trigger t WHERE t.form = f.id)",
        ) || (bool) $this->connection->fetchOne(
            "SELECT COUNT(*) FROM tl_page WHERE cpc_protected = '1' AND cpc_cookieName != '' AND (cpc_accesses IS NULL OR cpc_accesses = '')",
        );
    }

    public function run(): MigrationResult
    {
        $forms = $this->connection->fetchAllAssociative(
            "SELECT f.* FROM tl_form f WHERE f.cpc_generateCookie = '1' AND f.cpc_cookieName != ''
             AND NOT EXISTS (SELECT 1 FROM tl_cpc_trigger t WHERE t.form = f.id)",
        );

        $accessIds = [];

        foreach ($forms as $form) {
            $form = array_change_key_case($form);
            $name = (string) $form['cpc_cookiename'];

            $accessIds[$name] ??= $this->findOrCreateAccess($name, (int) $form['cpc_cookieduration']);

            $this->connection->insert('tl_cpc_trigger', [
                'tstamp' => time(),
                'title' => (string) $form['title'],
                'alias' => $this->uniqueAlias('form-'.$form['id']),
                'type' => 'whenProtectedPageIsReached' === $form['cpc_generatewhen'] ? 'email_link' : 'form',
                'accesses' => serialize([(string) $accessIds[$name]]),
                'form' => (int) $form['id'],
                'hideForm' => $form['cpc_hideifactivecookie'] ?? '',
                'tokenLifetime' => 7,
                'published' => 1,
            ]);
        }

        $pages = $this->connection->fetchAllAssociative(
            "SELECT id, cpc_cookieName AS name FROM tl_page WHERE cpc_protected = '1' AND cpc_cookieName != '' AND (cpc_accesses IS NULL OR cpc_accesses = '')",
        );

        foreach ($pages as $page) {
            $accessIds[$page['name']] ??= $this->findOrCreateAccess((string) $page['name'], 0);

            $this->connection->update('tl_page', ['cpc_accesses' => serialize([(string) $accessIds[$page['name']]])], ['id' => $page['id']]);
        }

        return $this->createResult(true, \sprintf('Converted %d form(s) and %d page(s). Old e-mail links (cpc_cookieToken) no longer work.', \count($forms), \count($pages)));
    }

    private function findOrCreateAccess(string $name, int $durationInSeconds): int
    {
        $id = $this->connection->fetchOne('SELECT id FROM tl_cpc_access WHERE alias = ?', [$name]);

        if (false !== $id) {
            return (int) $id;
        }

        $this->connection->insert('tl_cpc_access', [
            'tstamp' => time(),
            'title' => $name,
            'alias' => $name,
            'duration' => max(1, (int) ceil($durationInSeconds / 86400)),
        ]);

        return (int) $this->connection->lastInsertId();
    }

    private function uniqueAlias(string $alias): string
    {
        $candidate = $alias;

        for ($i = 2; $this->connection->fetchOne('SELECT id FROM tl_cpc_trigger WHERE alias = ?', [$candidate]); ++$i) {
            $candidate = $alias.'-'.$i;
        }

        return $candidate;
    }
}
