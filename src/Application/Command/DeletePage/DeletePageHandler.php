<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Application\Command\DeletePage;

use AlexandreBulete\DddPageBundle\Domain\Exception\PageHasTranslationsException;
use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\Repository\PageRepositoryInterface;

#[AsCommandHandler]
final readonly class DeletePageHandler
{
    public function __construct(
        private PageRepositoryInterface $pages,
    ) {}

    public function __invoke(DeletePageCommand $command): void
    {
        $page = $this->pages->findById($command->id)
            ?? throw new EntityNotFoundException(Page::class, $command->id);

        if (!$page->isTranslation()) {
            $translations = array_values(array_filter(
                $this->pages->versionsOf($page->id),
                static fn (Page $version): bool => !$version->id->equals($page->id),
            ));
            if ($translations !== []) {
                throw new PageHasTranslationsException(array_map(static fn (Page $t): string => $t->locale->value(), $translations));
            }
        }

        $page->delete();
        $this->pages->remove($page);
    }
}
