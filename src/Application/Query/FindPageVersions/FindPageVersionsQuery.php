<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Application\Query\FindPageVersions;

use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;

/**
 * Every version of a page, online or not: the original first, then its
 * translations. For the back office.
 *
 * @implements QueryInterface<list<Page>>
 */
final readonly class FindPageVersionsQuery implements QueryInterface
{
    public function __construct(
        public PageId $id,
    ) {}
}
