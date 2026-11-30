<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Infrastructure\Doctrine\Migrations;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Psr\Log\LoggerInterface;

/**
 * Pages in languages. Expand-only: every page there is gets the site's
 * language, which stays the column's default, so code that does not know
 * languages keeps writing pages that are; the address becomes unique within
 * a language, which every existing page already satisfies.
 */
final class Version20261201120000 extends AbstractMigration
{
    public function __construct(
        Connection $connection,
        LoggerInterface $logger,
        private readonly string $defaultLocale = 'en',
    ) {
        parent::__construct($connection, $logger);
    }

    public function getDescription(): string
    {
        return 'Page: a language, and the original a translation points to.';
    }

    public function up(Schema $schema): void
    {
        $page = $schema->getTable('page');
        $page->addColumn('locale', Types::STRING, ['length' => 12, 'default' => $this->defaultLocale]);
        $page->addColumn('translation_of', Types::GUID, ['notnull' => false]);
        foreach ($page->getIndexes() as $index) {
            if ($index->isUnique() && !$index->isPrimary() && $index->getColumns() === ['slug']) {
                $page->dropIndex($index->getName());
            }
        }
        $page->addUniqueIndex(['locale', 'slug'], 'uniq_page_locale_slug');
        $page->addUniqueIndex(['translation_of', 'locale'], 'uniq_page_translation');
    }

    public function down(Schema $schema): void
    {
        $page = $schema->getTable('page');
        $page->dropIndex('uniq_page_translation');
        $page->dropIndex('uniq_page_locale_slug');
        $page->addUniqueIndex(['slug']);
        $page->dropColumn('translation_of');
        $page->dropColumn('locale');
    }
}
