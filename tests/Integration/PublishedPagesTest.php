<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Tests\Integration;

use AlexandreBulete\DddFoundation\Application\Check\CheckStatus;
use AlexandreBulete\DddFoundation\Application\Check\ContentCheck;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddFoundation\Infrastructure\Locale\ConfiguredLocales;
use AlexandreBulete\DddPageBundle\Application\Check\PageChecker;
use AlexandreBulete\DddPageBundle\Application\Command\ChangePageSlug\ChangePageSlugCommand;
use AlexandreBulete\DddPageBundle\Application\Command\ChangePageSlug\ChangePageSlugHandler;
use AlexandreBulete\DddPageBundle\Application\Command\CreatePage\CreatePageCommand;
use AlexandreBulete\DddPageBundle\Application\Command\CreatePage\CreatePageHandler;
use AlexandreBulete\DddPageBundle\Application\Command\DeletePage\DeletePageCommand;
use AlexandreBulete\DddPageBundle\Application\Command\DeletePage\DeletePageHandler;
use AlexandreBulete\DddPageBundle\Application\Command\PlacePage\PlacePageCommand;
use AlexandreBulete\DddPageBundle\Application\Command\PlacePage\PlacePageHandler;
use AlexandreBulete\DddPageBundle\Application\Command\PublishPage\PublishPageCommand;
use AlexandreBulete\DddPageBundle\Application\Command\PublishPage\PublishPageHandler;
use AlexandreBulete\DddPageBundle\Application\Command\TranslatePage\TranslatePageCommand;
use AlexandreBulete\DddPageBundle\Application\Command\TranslatePage\TranslatePageHandler;
use AlexandreBulete\DddPageBundle\Application\Query\FindPublishedPage\FindPublishedPageHandler;
use AlexandreBulete\DddPageBundle\Application\Query\FindPublishedPage\FindPublishedPageQuery;
use AlexandreBulete\DddPageBundle\Application\Query\FindPublishedPageVersions\FindPublishedPageVersionsHandler;
use AlexandreBulete\DddPageBundle\Application\Query\FindPublishedPageVersions\FindPublishedPageVersionsQuery;
use AlexandreBulete\DddPageBundle\Domain\Exception\PageHasTranslationsException;
use AlexandreBulete\DddPageBundle\Domain\Exception\PageNotFoundException;
use AlexandreBulete\DddPageBundle\Domain\Exception\PlacementTakenException;
use AlexandreBulete\DddPageBundle\Domain\Exception\SlugAlreadyUsedException;
use AlexandreBulete\DddPageBundle\Domain\Exception\TranslationExistsException;
use AlexandreBulete\DddPageBundle\Domain\Exception\UnknownLocaleException;
use AlexandreBulete\DddPageBundle\Domain\Exception\UnknownPlacementException;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\Placement;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPageBundle\Infrastructure\Config\ConfiguredPlacementCatalog;
use AlexandreBulete\DddPageBundle\Infrastructure\Doctrine\DoctrinePageRepository;
use AlexandreBulete\DddPageBundle\Infrastructure\Text\AsciiSlugGenerator;
use AlexandreBulete\DddPageBundle\Tests\Integration\Fixture\NullEventPublisher;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class PublishedPagesTest extends TestCase
{
    private EntityManagerInterface $em;
    private DoctrinePageRepository $pages;
    private MockClock $clock;
    private ConfiguredLocales $locales;

    protected function setUp(): void
    {
        $this->em = PageDatabase::migrated();
        $this->pages = new DoctrinePageRepository($this->em, new NullEventPublisher());
        $this->clock = new MockClock('2026-11-24 10:00:00');
        $this->locales = new ConfiguredLocales(['fr', 'en'], PageDatabase::DEFAULT_LOCALE);
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->close();
    }

    #[Test]
    public function only_pages_online_are_public_by_title(): void
    {
        $this->online($this->create('Politique de confidentialité'));
        $this->online($this->create('Mentions légales'));
        $this->create('Brouillon');
        $this->em->clear();

        self::assertSame(['Mentions légales', 'Politique de confidentialité'], array_map(static fn (Page $p): string => $p->title, $this->pages->published(LocaleVO::fromString('fr'))));

        $find = new FindPublishedPageHandler($this->pages, $this->locales);
        self::assertSame('Mentions légales', $find(new FindPublishedPageQuery(Slug::fromString('mentions-legales')))->title);
        $this->expectException(PageNotFoundException::class);
        $find(new FindPublishedPageQuery(Slug::fromString('brouillon')));
    }

    #[Test]
    public function two_pages_never_share_an_address(): void
    {
        $this->create('Mentions légales');
        $other = $this->create('Crédits');

        $this->expectException(SlugAlreadyUsedException::class);
        (new ChangePageSlugHandler($this->pages, $this->clock))(new ChangePageSlugCommand($other->id, Slug::fromString('mentions-legales')));
    }

    #[Test]
    public function a_placement_lists_its_pages_online_only(): void
    {
        $this->place($this->online($this->create('Mentions légales')), 'legal');
        $this->place($this->create('Brouillon légal'), 'legal');
        $this->online($this->create('Ailleurs'));
        $this->em->clear();

        self::assertSame(['Mentions légales'], array_map(static fn (Page $p): string => $p->title, $this->pages->published(LocaleVO::fromString('fr'), Placement::fromString('legal'))));
        self::assertCount(2, $this->pages->published(LocaleVO::fromString('fr')));
    }

    #[Test]
    public function an_exclusive_placement_holds_one_page(): void
    {
        $this->place($this->create('À propos'), 'about');
        $this->place($this->create('Mentions'), 'legal');
        $other = $this->create('Qui suis-je');

        try {
            $this->place($other, 'about');
            self::fail('Expected the placement to be taken.');
        } catch (PlacementTakenException $e) {
            self::assertSame('À propos', $e->holder);
        }

        $this->expectException(UnknownPlacementException::class);
        $this->place($other, 'sidebar');
    }

    #[Test]
    public function a_translation_has_its_own_address_in_its_language(): void
    {
        $original = $this->online($this->create('Mentions légales'));
        $english = $this->translate($original, 'en');
        $this->em->clear();

        // Same slug, two languages, two pages; the English one is still offline.
        $find = new FindPublishedPageHandler($this->pages, $this->locales);
        self::assertSame('fr', $find(new FindPublishedPageQuery(Slug::fromString('mentions-legales')))->locale->value());
        self::assertSame([], $this->pages->published(LocaleVO::fromString('en')));

        $this->online($english);
        $this->em->clear();
        self::assertSame('en', $find(new FindPublishedPageQuery(Slug::fromString('mentions-legales'), LocaleVO::fromString('en')))->locale->value());

        $versions = (new FindPublishedPageVersionsHandler($this->pages))(new FindPublishedPageVersionsQuery($english->id));
        self::assertSame(['fr', 'en'], array_map(static fn (Page $p): string => $p->locale->value(), $versions));
    }

    #[Test]
    public function one_version_per_language_of_the_site(): void
    {
        $original = $this->create('Crédits');
        $this->translate($original, 'en');

        try {
            $this->translate($original, 'en');
            self::fail('Expected the English version to exist already.');
        } catch (TranslationExistsException $e) {
            self::assertSame('en', $e->locale->value());
        }

        $this->expectException(UnknownLocaleException::class);
        $this->translate($original, 'de');
    }

    #[Test]
    public function an_original_goes_after_its_translations(): void
    {
        $original = $this->create('Crédits');
        $english = $this->translate($original, 'en');
        $delete = new DeletePageHandler($this->pages);

        try {
            $delete(new DeletePageCommand($original->id));
            self::fail('Expected the original to be kept while translated.');
        } catch (PageHasTranslationsException $e) {
            self::assertSame(['en'], $e->locales);
        }

        $delete(new DeletePageCommand($english->id));
        $delete(new DeletePageCommand($original->id));
        $this->em->clear();
        self::assertNull($this->pages->findById($original->id));
    }

    #[Test]
    public function theVersionsOfSeveralPagesAreReadAtOnce(): void
    {
        $about = $this->create('À propos');
        $english = $this->translate($about, 'en');
        $credits = $this->create('Crédits');
        $this->em->clear();

        $families = $this->pages->versionsOfEach([$english->originalId(), $credits->id, PageId::generate()]);

        self::assertSame([(string) $about->id, (string) $credits->id], array_keys($families));
        self::assertSame(['fr', 'en'], array_map(static fn (Page $page): string => $page->locale->value(), $families[(string) $about->id]));
        self::assertCount(1, $families[(string) $credits->id]);
        self::assertSame([], $this->pages->versionsOfEach([]));
    }

    private function translate(Page $page, string $locale): Page
    {
        return (new TranslatePageHandler($this->pages, $this->locales, $this->clock))(new TranslatePageCommand($page->id, LocaleVO::fromString($locale)));
    }

    private function place(Page $page, ?string $placement): Page
    {
        $catalog = new ConfiguredPlacementCatalog([
            'legal' => ['label' => 'Footer', 'exclusive' => false],
            'about' => ['label' => 'About', 'exclusive' => true],
        ]);

        return (new PlacePageHandler($this->pages, $catalog))(new PlacePageCommand($page->id, $placement === null ? null : Placement::fromString($placement)));
    }

    #[Test]
    public function a_page_is_checked_with_its_text_and_its_translations(): void
    {
        $original = $this->online($this->create('Mentions légales'));
        $english = $this->translate($original, 'en');
        $this->em->clear();

        $checks = (new PageChecker($this->pages, $this->locales))->check(PageChecker::KIND, [(string) $original->id, (string) $english->id, 'unknown']);

        self::assertSame([(string) $original->id, (string) $english->id], array_keys($checks));
        // A legal notice: no length nor link expected.
        self::assertSame(['text.words', 'translation.versions', 'translation.translated'], array_map(static fn (ContentCheck $check): string => $check->id, $checks[(string) $original->id]));
        self::assertSame(CheckStatus::Review, $checks[(string) $english->id][1]->status);
    }

    private function create(string $title): Page
    {
        return (new CreatePageHandler($this->pages, new AsciiSlugGenerator(), $this->clock, $this->locales))(new CreatePageCommand($title, null, 'Texte.'));
    }

    private function online(Page $page): Page
    {
        return (new PublishPageHandler($this->pages, $this->clock))(new PublishPageCommand($page->id));
    }
}
