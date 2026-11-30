<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Infrastructure\Doctrine;

use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Events;

/**
 * The `locale` column defaults to the site's language, as the migration that
 * adds it does: a page written before (or by code that does not know
 * languages yet) is in that language. The mapping cannot say it, the language
 * belongs to the application.
 */
#[AsDoctrineListener(event: Events::loadClassMetadata)]
final readonly class LocaleColumnDefault
{
    public function __construct(
        private string $defaultLocale,
    ) {}

    public function loadClassMetadata(LoadClassMetadataEventArgs $event): void
    {
        $metadata = $event->getClassMetadata();
        if ($metadata->getName() !== Page::class || !isset($metadata->fieldMappings['locale'])) {
            return;
        }

        $mapping = $metadata->fieldMappings['locale'];
        $mapping->options = ['default' => $this->defaultLocale] + ($mapping->options ?? []);
    }
}
