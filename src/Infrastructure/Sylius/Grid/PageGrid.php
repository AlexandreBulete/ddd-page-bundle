<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddPageBundle\Infrastructure\Sylius\Resource\PageResource;
use AlexandreBulete\DddSyliusBundle\Grid\ChecksField;
use AlexandreBulete\DddSyliusBundle\Grid\LocaleFilter;
use AlexandreBulete\DddSyliusBundle\Grid\TranslationsField;
use Sylius\Bundle\GridBundle\Builder\Action\CreateAction;
use Sylius\Bundle\GridBundle\Builder\Action\DeleteAction;
use Sylius\Bundle\GridBundle\Builder\Action\UpdateAction;
use Sylius\Bundle\GridBundle\Builder\ActionGroup\ItemActionGroup;
use Sylius\Bundle\GridBundle\Builder\ActionGroup\MainActionGroup;
use Sylius\Bundle\GridBundle\Builder\Field\DateTimeField;
use Sylius\Bundle\GridBundle\Builder\Field\StringField;
use Sylius\Bundle\GridBundle\Builder\Field\TwigField;
use Sylius\Bundle\GridBundle\Grid\AbstractGrid;
use Sylius\Bundle\GridBundle\Grid\ResourceAwareGridInterface;
use Sylius\Component\Grid\Builder\GridBuilderInterface;

class PageGrid extends AbstractGrid implements ResourceAwareGridInterface
{
    public function __construct(
        private readonly LocalesInterface $locales,
    ) {}

    public static function getName(): string
    {
        return self::class;
    }

    public function buildGrid(GridBuilderInterface $gridBuilder): void
    {
        $gridBuilder
            ->setProvider(PageGridProvider::class)
            ->orderBy('title', 'asc')
            ->addField(StringField::create('title')->setLabel('page.page.title')->setSortable(true));
        // Languages only where there is a choice of them: the originals by
        // default, each with a badge per other language.
        if ($this->locales->isMultilingual()) {
            $gridBuilder
                ->addFilter(LocaleFilter::create($this->locales, 'page.page.locale'))
                ->addField(StringField::create('locale')->setLabel('page.page.locale'))
                ->addField(TranslationsField::create('page_admin_page_update'));
        }
        $gridBuilder
            ->addField(StringField::create('slug')->setLabel('page.slug.label'))
            ->addField(StringField::create('placementLabel')->setLabel('page.page.placement'))
            ->addField(ChecksField::create())
            ->addField(TwigField::create('published', '@DddSylius/admin/grid/field/status.html.twig')->setLabel('page.page.status')->setPath('adminStatus')->setSortable(true, 'published'))
            ->addField(DateTimeField::create('updatedAt')->setLabel('page.page.updated_at')->setSortable(true))
            ->addActionGroup(MainActionGroup::create(CreateAction::create()))
            ->addActionGroup(ItemActionGroup::create(UpdateAction::create(), DeleteAction::create()))
        ;
    }

    public function getResourceClass(): string
    {
        return PageResource::class;
    }
}
