<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Application\Check;

use AlexandreBulete\DddFoundation\Application\Check\ContentCheckerInterface;
use AlexandreBulete\DddFoundation\Application\Check\MarkdownChecks;
use AlexandreBulete\DddFoundation\Application\Check\TranslatedVersion;
use AlexandreBulete\DddFoundation\Application\Check\TranslationChecks;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\Repository\PageRepositoryInterface;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;

/**
 * A page's checks: its text (there is one, its pictures are described; its
 * length and links only if asked, a legal notice needs neither), and its
 * translations.
 */
final readonly class PageChecker implements ContentCheckerInterface
{
    public const string KIND = 'page.page';

    public function __construct(
        private PageRepositoryInterface $pages,
        private LocalesInterface $locales,
        // page.checks.min_words / page.checks.internal_link
        private int $minWords = 0,
        private bool $internalLink = false,
    ) {}

    public function supports(string $kind): bool
    {
        return $kind === self::KIND;
    }

    public function check(string $kind, array $ids): array
    {
        $asGiven = [];
        foreach ($ids as $id) {
            $parsed = self::id($id);
            if ($parsed !== null) {
                // The same ULID may be spelled another way: answer under the id as given.
                $asGiven[(string) $parsed] = $id;
            }
        }
        $pages = $this->pages->findByIds(array_map(PageId::fromString(...), array_keys($asGiven)));
        $originals = [];
        foreach ($pages as $page) {
            $originals[(string) $page->originalId()] = $page->originalId();
        }
        $families = $this->pages->versionsOfEach(array_values($originals));
        $locales = array_map(static fn ($locale): string => $locale->value(), $this->locales->enabled());

        $checks = [];
        foreach ($pages as $page) {
            $family = array_map(
                static fn (Page $version): TranslatedVersion => new TranslatedVersion((string) $version->id, $version->locale->value(), $version->title, $version->published),
                $families[(string) $page->originalId()] ?? [$page],
            );
            $checks[$asGiven[(string) $page->id]] = [
                ...MarkdownChecks::of($page->body, $this->minWords, $this->internalLink),
                ...TranslationChecks::of((string) $page->id, $family, $locales),
            ];
        }

        return $checks;
    }

    private static function id(string $id): ?PageId
    {
        try {
            return PageId::fromString($id);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
