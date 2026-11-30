<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Application\Command\TranslatePage;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddPageBundle\Domain\Exception\SlugAlreadyUsedException;
use AlexandreBulete\DddPageBundle\Domain\Exception\TranslationExistsException;
use AlexandreBulete\DddPageBundle\Domain\Exception\UnknownLocaleException;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\Repository\PageRepositoryInterface;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class TranslatePageHandler
{
    public function __construct(
        private PageRepositoryInterface $pages,
        private LocalesInterface $locales,
        private ClockInterface $clock,
    ) {}

    public function __invoke(TranslatePageCommand $command): Page
    {
        $page = $this->pages->findById($command->id)
            ?? throw new EntityNotFoundException(Page::class, $command->id);
        if (!$this->locales->isEnabled($command->locale)) {
            throw new UnknownLocaleException($command->locale);
        }
        foreach ($this->pages->versionsOf($page->originalId()) as $version) {
            if ($version->locale->equals($command->locale)) {
                throw new TranslationExistsException($command->locale, $version->title);
            }
        }
        // The same address in the other language, the usual case; otherwise
        // the address is changed on the translation, after.
        if ($this->pages->findBySlug($page->slug, $command->locale) !== null) {
            throw new SlugAlreadyUsedException($page->slug);
        }

        $translation = $page->translateInto(PageId::generate(), $command->locale, $this->clock->now());
        $this->pages->save($translation);

        return $translation;
    }
}
