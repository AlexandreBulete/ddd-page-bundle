<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Application\Query\FindPublishedPages;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\Repository\PageRepositoryInterface;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;

#[AsQueryHandler]
final readonly class FindPublishedPagesHandler
{
    public function __construct(
        private PageRepositoryInterface $pages,
        private LocalesInterface $locales,
    ) {}

    /**
     * @return list<Page>
     */
    public function __invoke(FindPublishedPagesQuery $query): array
    {
        return $this->pages->published($query->locale ?? $this->locales->default(), $query->placement);
    }
}
