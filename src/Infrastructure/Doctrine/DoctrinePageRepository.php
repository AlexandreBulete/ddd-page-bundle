<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Infrastructure\Doctrine;

use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\Repository\PageRepositoryInterface;
use AlexandreBulete\DddPageBundle\Domain\Service\DomainEventPublisherInterface;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\Placement;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPageBundle\Infrastructure\Doctrine\Type\LocaleType;
use AlexandreBulete\DddPageBundle\Infrastructure\Doctrine\Type\PageIdType;
use AlexandreBulete\DddPageBundle\Infrastructure\Doctrine\Type\PlacementType;
use AlexandreBulete\DddPageBundle\Infrastructure\Doctrine\Type\SlugType;
use AlexandreBulete\DddDoctrineBridge\DoctrineRepository;
use AlexandreBulete\DddFoundation\Domain\ValueObject\IdentifierVO;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @extends DoctrineRepository<Page>
 */
final class DoctrinePageRepository extends DoctrineRepository implements PageRepositoryInterface
{
    private const string ALIAS = 'page';

    public function __construct(
        EntityManagerInterface $em,
        private readonly DomainEventPublisherInterface $eventPublisher,
    ) {
        parent::__construct($em, Page::class, self::ALIAS);
    }

    public function save(Page $page): void
    {
        $this->em->wrapInTransaction(function () use ($page): void {
            $this->em->persist($page);
            $this->em->flush();
            $this->eventPublisher->publishAll($page->releaseEvents());
        });
    }

    public function remove(Page $page): void
    {
        $this->em->wrapInTransaction(function () use ($page): void {
            $this->em->remove($page);
            $this->em->flush();
            $this->eventPublisher->publishAll($page->releaseEvents());
        });
    }

    public function findById(IdentifierVO $id): ?Page
    {
        return $this->em->find(Page::class, $id->value());
    }

    public function findBySlug(Slug $slug, LocaleVO $locale): ?Page
    {
        $page = $this->em->createQueryBuilder()
            ->select('p')
            ->from(Page::class, 'p')
            ->where('p.slug = :slug')
            ->andWhere('p.locale = :locale')
            ->setParameter('slug', $slug, SlugType::NAME)
            ->setParameter('locale', $locale, LocaleType::NAME)
            ->getQuery()
            ->getOneOrNullResult();

        return $page instanceof Page ? $page : null;
    }

    public function published(LocaleVO $locale, ?Placement $placement = null): array
    {
        $query = $this->em->createQueryBuilder()
            ->select('p')
            ->from(Page::class, 'p')
            ->where('p.published = :published')
            ->andWhere('p.locale = :locale')
            ->setParameter('published', true)
            ->setParameter('locale', $locale, LocaleType::NAME)
            ->orderBy('p.title', 'ASC');
        if ($placement !== null) {
            $query->andWhere('p.placement = :placement')->setParameter('placement', $placement, PlacementType::NAME);
        }

        /** @var list<Page> $pages */
        $pages = $query->getQuery()->getResult();

        return $pages;
    }

    public function placedAt(Placement $placement, LocaleVO $locale): array
    {
        /** @var list<Page> $pages */
        $pages = $this->em->createQueryBuilder()
            ->select('p')
            ->from(Page::class, 'p')
            ->where('p.placement = :placement')
            ->andWhere('p.locale = :locale')
            ->setParameter('placement', $placement, PlacementType::NAME)
            ->setParameter('locale', $locale, LocaleType::NAME)
            ->orderBy('p.title', 'ASC')
            ->getQuery()
            ->getResult();

        return $pages;
    }

    public function versionsOf(PageId $original): array
    {
        /** @var list<Page> $pages */
        $pages = $this->em->createQueryBuilder()
            ->select('p')
            ->from(Page::class, 'p')
            ->where('p.id = :original')
            ->orWhere('p.translationOf = :original')
            ->setParameter('original', $original, PageIdType::NAME)
            ->getQuery()
            ->getResult();

        usort($pages, self::originalFirst(...));

        return $pages;
    }

    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        /** @var list<Page> $found */
        $found = $this->em->createQueryBuilder()
            ->select('p')
            ->from(Page::class, 'p')
            ->where('p.id IN (:ids)')
            ->setParameter('ids', array_map(static fn (PageId $id): string => $id->toRfc4122(), $ids))
            ->getQuery()
            ->getResult();

        $byId = [];
        foreach ($found as $page) {
            $byId[(string) $page->id] = $page;
        }

        $ordered = [];
        foreach ($ids as $id) {
            if (isset($byId[(string) $id])) {
                $ordered[] = $byId[(string) $id];
            }
        }

        return $ordered;
    }

    public function versionsOfEach(array $originals): array
    {
        if ($originals === []) {
            return [];
        }

        $ids = array_map(static fn (PageId $id): string => $id->toRfc4122(), $originals);
        /** @var list<Page> $pages */
        $pages = $this->em->createQueryBuilder()
            ->select('p')
            ->from(Page::class, 'p')
            ->where('p.id IN (:ids)')
            ->orWhere('p.translationOf IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
        usort($pages, self::originalFirst(...));

        $families = [];
        foreach ($pages as $page) {
            $families[(string) $page->originalId()][] = $page;
        }

        return $families;
    }

    /**
     * The original first, then the translations by language.
     */
    private static function originalFirst(Page $a, Page $b): int
    {
        return [$a->isTranslation(), $a->locale->value()] <=> [$b->isTranslation(), $b->locale->value()];
    }
}
