<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Domain\Repository;

use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\Placement;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddFoundation\Domain\Repository\RepositoryInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;

/**
 * @extends RepositoryInterface<Page>
 */
interface PageRepositoryInterface extends RepositoryInterface
{
    public function save(Page $page): void;

    public function remove(Page $page): void;

    /**
     * A slug is unique within a language: `/about` and `/en/about` are two pages.
     */
    public function findBySlug(Slug $slug, LocaleVO $locale): ?Page;

    /**
     * Every page online in a language, by title; only those of a placement
     * when given.
     *
     * @return list<Page>
     */
    public function published(LocaleVO $locale, ?Placement $placement = null): array;

    /**
     * Every page of a placement in a language, online or not.
     *
     * @return list<Page>
     */
    public function placedAt(Placement $placement, LocaleVO $locale): array;

    /**
     * Every version of a page: the original first, then its translations.
     *
     * @return list<Page>
     */
    public function versionsOf(PageId $original): array;

    /**
     * The versions of several pages at once, by original (as a string), each
     * ordered as versionsOf() orders them; an original that does not exist
     * is left out.
     *
     * @param list<PageId> $originals
     *
     * @return array<string, list<Page>>
     */
    public function versionsOfEach(array $originals): array;

    /**
     * In the order of the identifiers given; unknown ones are left out.
     *
     * @param list<PageId> $ids
     *
     * @return list<Page>
     */
    public function findByIds(array $ids): array;
}
