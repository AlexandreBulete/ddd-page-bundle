<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Application\Command\TranslatePage;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;

/**
 * Starts the version of a page in another language of the site: offline, a
 * copy of the page to rewrite. One version per language.
 *
 * @implements CommandInterface<Page>
 */
final readonly class TranslatePageCommand implements CommandInterface
{
    public function __construct(
        public PageId $id,
        public LocaleVO $locale,
    ) {}
}
