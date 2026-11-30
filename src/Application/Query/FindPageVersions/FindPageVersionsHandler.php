<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Application\Query\FindPageVersions;

use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\Repository\PageRepositoryInterface;

#[AsQueryHandler]
final readonly class FindPageVersionsHandler
{
    public function __construct(
        private PageRepositoryInterface $pages,
    ) {}

    /**
     * @return list<Page>
     */
    public function __invoke(FindPageVersionsQuery $query): array
    {
        $page = $this->pages->findById($query->id)
            ?? throw new EntityNotFoundException(Page::class, $query->id);

        return $this->pages->versionsOf($page->originalId());
    }
}
