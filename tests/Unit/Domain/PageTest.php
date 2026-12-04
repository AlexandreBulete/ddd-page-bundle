<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Tests\Unit\Domain;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPageBundle\Domain\Event\PageCreated;
use AlexandreBulete\DddPageBundle\Domain\Event\PageTranslated;
use AlexandreBulete\DddPageBundle\Domain\Exception\SameLanguageException;
use AlexandreBulete\DddPageBundle\Domain\Event\PagePlaced;
use AlexandreBulete\DddPageBundle\Domain\Event\PagePublished;
use AlexandreBulete\DddPageBundle\Domain\Event\PageSlugChanged;
use AlexandreBulete\DddPageBundle\Domain\Exception\EmptyPageException;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\Placement;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\Slug;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PageTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-11-24 10:00:00');
    }

    #[Test]
    public function a_new_page_is_offline(): void
    {
        $page = Page::create(PageId::generate(), ' Legal notice ', Slug::fromString('legal-notice'), 'Text.', $this->now, LocaleVO::fromString('fr'));

        self::assertSame('Legal notice', $page->title);
        self::assertFalse($page->published);
        self::assertInstanceOf(PageCreated::class, $page->releaseEvents()[0]);
    }

    #[Test]
    public function an_empty_page_cannot_go_online_nor_be_emptied_once_online(): void
    {
        $page = Page::create(PageId::generate(), 'Privacy', Slug::fromString('privacy'), '  ', $this->now, LocaleVO::fromString('fr'));
        try {
            $page->publish($this->now);
            self::fail('An empty page went online.');
        } catch (EmptyPageException) {
        }

        $page->rewrite('What we keep, and why.', $this->now);
        $page->publish($this->now);
        self::assertTrue($page->published);

        $this->expectException(EmptyPageException::class);
        $page->rewrite('', $this->now);
    }

    #[Test]
    public function only_changes_are_recorded_and_dated(): void
    {
        $page = Page::create(PageId::generate(), 'Privacy', Slug::fromString('privacy'), 'Text.', $this->now, LocaleVO::fromString('fr'));
        $page->releaseEvents();
        $later = $this->now->modify('+1 day');

        $page->retitle('Privacy', $later);
        $page->rewrite('Text.', $later);
        self::assertEquals($this->now, $page->updatedAt);

        $page->changeSlug(Slug::fromString('privacy-policy'), $later);
        $page->publish($later);
        $page->publish($later);

        $events = $page->releaseEvents();
        self::assertCount(2, $events);
        self::assertInstanceOf(PageSlugChanged::class, $events[0]);
        self::assertSame('privacy', $events[0]->previousSlug);
        self::assertSame('fr', $events[0]->locale);
        self::assertInstanceOf(PagePublished::class, $events[1]);
        self::assertEquals($later, $page->updatedAt);
    }

    #[Test]
    public function placing_a_page_keeps_its_date_and_records_the_move(): void
    {
        $page = Page::create(PageId::generate(), 'Legal notice', Slug::fromString('legal-notice'), 'Text.', $this->now, LocaleVO::fromString('fr'));
        $page->releaseEvents();

        $page->place(Placement::fromString('legal'));
        $page->place(Placement::fromString('legal'));
        $page->place(null);

        $events = $page->releaseEvents();
        self::assertCount(2, $events);
        self::assertInstanceOf(PagePlaced::class, $events[1]);
        self::assertSame('legal', $events[1]->previousPlacement);
        self::assertNull($page->placement);
        self::assertEquals($this->now, $page->updatedAt);
    }

    #[Test]
    public function a_placement_is_a_lowercase_key(): void
    {
        self::assertSame('footer_legal', Placement::fromString(' footer_legal ')->value());
        $this->expectException(\InvalidArgumentException::class);
        Placement::fromString('Footer legal');
    }

    #[Test]
    public function a_slug_is_lowercase_letters_digits_and_hyphens(): void
    {
        self::assertSame('legal-notice', Slug::fromString(' Legal-Notice ')->value());

        $this->expectException(\InvalidArgumentException::class);
        Slug::fromString('legal--notice');
    }

    #[Test]
    public function a_translation_starts_from_its_original_and_points_to_it(): void
    {
        $original = Page::create(PageId::generate(), 'À propos', Slug::fromString('a-propos'), 'Texte.', $this->now, LocaleVO::fromString('fr'));
        $original->place(Placement::fromString('about'));
        $english = $original->translateInto(PageId::generate(), LocaleVO::fromString('en'), $this->now);

        self::assertSame(['À propos', 'a-propos', 'Texte.', 'en'], [$english->title, $english->slug->value(), $english->body, $english->locale->value()]);
        self::assertFalse($english->published);
        self::assertSame('about', $english->placement?->value());
        self::assertTrue($english->originalId()->equals($original->id));
        self::assertInstanceOf(PageTranslated::class, $english->releaseEvents()[1]);

        // Asked from a translation, a translation still points to the original.
        $spanish = $english->translateInto(PageId::generate(), LocaleVO::fromString('es'), $this->now);
        self::assertTrue($spanish->originalId()->equals($original->id));
        self::assertFalse($original->isTranslation());
    }

    #[Test]
    public function a_page_is_not_translated_into_its_own_language(): void
    {
        $page = Page::create(PageId::generate(), 'Mentions', Slug::fromString('mentions'), 'Texte.', $this->now, LocaleVO::fromString('fr'));

        $this->expectException(SameLanguageException::class);

        $page->translateInto(PageId::generate(), LocaleVO::fromString('fr'), $this->now);
    }
}
