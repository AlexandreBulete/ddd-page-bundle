<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Application\Query\FindPublishedPageVersions;

use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;

/**
 * The versions of a page online, the page itself included: the languages a
 * reader can switch to. A version offline is left out, the public must not
 * learn it exists.
 *
 * @implements QueryInterface<list<Page>>
 */
#[PublicAccess]
final readonly class FindPublishedPageVersionsQuery implements QueryInterface
{
    public function __construct(
        public PageId $id,
    ) {}
}
