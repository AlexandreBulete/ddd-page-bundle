<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Application\Query\FindPublishedPageVersions;

use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\Repository\PageRepositoryInterface;

#[AsQueryHandler]
final readonly class FindPublishedPageVersionsHandler
{
    public function __construct(
        private PageRepositoryInterface $pages,
    ) {}

    /**
     * @return list<Page>
     */
    public function __invoke(FindPublishedPageVersionsQuery $query): array
    {
        $page = $this->pages->findById($query->id)
            ?? throw new EntityNotFoundException(Page::class, $query->id);

        return array_values(array_filter(
            $this->pages->versionsOf($page->originalId()),
            static fn (Page $version): bool => $version->published,
        ));
    }
}
