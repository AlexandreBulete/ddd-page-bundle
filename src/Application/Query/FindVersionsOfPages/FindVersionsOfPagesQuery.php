<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Application\Query\FindVersionsOfPages;

use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;

/**
 * The versions of several pages at once, by original: what a list of the back
 * office shows of each page's other languages.
 *
 * @implements QueryInterface<array<string, list<Page>>>
 */
final readonly class FindVersionsOfPagesQuery implements QueryInterface
{
    /**
     * @param list<PageId> $originals
     */
    public function __construct(
        public array $originals,
    ) {}
}
