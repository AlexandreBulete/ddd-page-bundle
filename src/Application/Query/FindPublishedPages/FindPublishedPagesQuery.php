<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Application\Query\FindPublishedPages;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\Placement;
use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;

/**
 * Every page online in a language (the default one unless told), by title —
 * of one placement when given: a footer, a menu, a sitemap.
 *
 * @implements QueryInterface<list<Page>>
 */
#[PublicAccess]
final readonly class FindPublishedPagesQuery implements QueryInterface
{
    public function __construct(
        public ?Placement $placement = null,
        public ?LocaleVO $locale = null,
    ) {}
}
