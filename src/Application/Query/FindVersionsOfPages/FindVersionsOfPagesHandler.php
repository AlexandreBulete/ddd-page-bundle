<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Application\Query\FindVersionsOfPages;

use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\Repository\PageRepositoryInterface;

#[AsQueryHandler]
final readonly class FindVersionsOfPagesHandler
{
    public function __construct(
        private PageRepositoryInterface $pages,
    ) {}

    /**
     * @return array<string, list<Page>>
     */
    public function __invoke(FindVersionsOfPagesQuery $query): array
    {
        return $this->pages->versionsOfEach($query->originals);
    }
}
