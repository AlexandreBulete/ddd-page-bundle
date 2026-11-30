<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A page was created as the translation of another, offline.
 */
final readonly class PageTranslated implements DomainEvent
{
    public function __construct(
        public string $pageId,
        public string $originalId,
        public string $locale,
    ) {}
}
