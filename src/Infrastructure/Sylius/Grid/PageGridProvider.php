<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddFoundation\Application\Check\ContentChecks;
use AlexandreBulete\DddFoundation\Application\Check\FindContentChecksQuery;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddPageBundle\Application\Check\PageChecker;
use AlexandreBulete\DddPageBundle\Application\Query\FindPages\FindPagesQuery;
use AlexandreBulete\DddPageBundle\Application\Query\FindVersionsOfPages\FindVersionsOfPagesQuery;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\Repository\PageRepositoryInterface;
use AlexandreBulete\DddPageBundle\Infrastructure\Config\ConfiguredPlacementCatalog;
use AlexandreBulete\DddPageBundle\Infrastructure\Sylius\Resource\PageResource;
use AlexandreBulete\DddSyliusBundle\Grid\GridPageResolver;
use AlexandreBulete\DddSyliusBundle\Grid\LocaleFilter;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationCoverage;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationVersion;
use Pagerfanta\Adapter\FixedAdapter;
use Pagerfanta\Pagerfanta;
use Pagerfanta\PagerfantaInterface;
use Sylius\Component\Grid\Data\DataProviderInterface;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;

final readonly class PageGridProvider implements DataProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private ConfiguredPlacementCatalog $placements,
        private LocalesInterface $locales,
    ) {}

    /**
     * @return PagerfantaInterface<PageResource>
     */
    public function getData(Grid $grid, Parameters $parameters): PagerfantaInterface
    {
        /** @var array<string, mixed> $criteria */
        $criteria = $parameters->get('criteria', []);
        /** @var array<string, string> $sorting */
        $sorting = $parameters->get('sorting', $grid->getSorting());

        /** @var PageRepositoryInterface $models */
        $models = $this->queryBus->ask(new FindPagesQuery(
            page: GridPageResolver::getCurrentPage($grid, $parameters),
            itemsPerPage: GridPageResolver::getItemsPerPage($grid, $parameters),
            criteria: LocaleFilter::criteria($criteria, $this->locales),
            withSorting: $sorting,
        ));

        /** @var list<Page> $pages */
        $pages = iterator_to_array($models, false);
        $families = $this->families($pages);
        $locales = array_map(static fn ($locale): string => $locale->value(), $this->locales->enabled());

        // The checks of the whole page, in one query.
        /** @var array<string, ContentChecks> $checks */
        $checks = $this->queryBus->ask(new FindContentChecksQuery(PageChecker::KIND, array_map(static fn (Page $page): string => (string) $page->id, $pages)));

        $data = [];
        foreach ($pages as $page) {
            $placement = $page->placement?->value();
            $resource = PageResource::fromModel($page, $placement === null ? null : ($this->placements->label($placement) ?? $placement));
            if ($families !== null) {
                $resource->translations = TranslationCoverage::badges(
                    (string) $page->id,
                    $families[(string) $page->originalId()] ?? [],
                    $locales,
                );
            }
            $resource->checks = $checks[(string) $page->id] ?? null;
            $data[] = $resource;
        }

        return new Pagerfanta(new FixedAdapter($models->count(), $data));
    }

    /**
     * The versions of the listed pages, in one query; null on a site in one
     * language, where there is nothing to show.
     *
     * @param list<Page> $pages
     *
     * @return array<string, list<TranslationVersion>>|null
     */
    private function families(array $pages): ?array
    {
        if (!$this->locales->isMultilingual() || $pages === []) {
            return null;
        }

        $originals = [];
        foreach ($pages as $page) {
            $originals[(string) $page->originalId()] = $page->originalId();
        }
        /** @var array<string, list<Page>> $versions */
        $versions = $this->queryBus->ask(new FindVersionsOfPagesQuery(array_values($originals)));

        return array_map(
            static fn (array $family): array => array_map(
                static fn (Page $version): TranslationVersion => new TranslationVersion(
                    (string) $version->id,
                    $version->locale->value(),
                    $version->title,
                    $version->published,
                    false,
                ),
                $family,
            ),
            $versions,
        );
    }
}
