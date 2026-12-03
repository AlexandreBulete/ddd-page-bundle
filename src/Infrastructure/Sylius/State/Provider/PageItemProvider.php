<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Infrastructure\Sylius\State\Provider;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddPageBundle\Application\Query\FindPage\FindPageQuery;
use AlexandreBulete\DddPageBundle\Application\Query\FindPageVersions\FindPageVersionsQuery;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;
use AlexandreBulete\DddPageBundle\Infrastructure\Sylius\Resource\PageResource;
use AlexandreBulete\DddPageBundle\Infrastructure\Symfony\PublicPage;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationVersion;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Context\Option\RequestOption;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProviderInterface;


final readonly class PageItemProvider implements ProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private PublicPage $publicPage,
        private LocalesInterface $locales,
    ) {}

    public function provide(Operation $operation, Context $context): ?PageResource
    {
        $id = $context->get(RequestOption::class)?->request()->attributes->getString('id');
        if ($id === null || $id === '') {
            return null;
        }

        /** @var Page $page */
        $page = $this->queryBus->ask(new FindPageQuery(PageId::fromString($id)));

        $resource = PageResource::fromModel($page);
        if ($page->published) {
            $resource->publicUrl = $this->publicPage->url($page->slug->value(), $page->locale->value());
        }
        if ($this->locales->isMultilingual()) {
            /** @var list<Page> $versions */
            $versions = $this->queryBus->ask(new FindPageVersionsQuery($page->id));
            $present = [];
            foreach ($versions as $version) {
                $present[] = $version->locale->value();
                $resource->versions[] = new TranslationVersion(
                    (string) $version->id,
                    $version->locale->value(),
                    $version->title,
                    $version->published,
                    $version->id->equals($page->id),
                );
            }
            foreach ($this->locales->enabled() as $locale) {
                if (!in_array($locale->value(), $present, true)) {
                    $resource->missingLocales[] = $locale->value();
                }
            }
        }

        return $resource;
    }
}
