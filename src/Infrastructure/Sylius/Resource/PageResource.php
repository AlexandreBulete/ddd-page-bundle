<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Infrastructure\Sylius\Resource;

use AlexandreBulete\DddFoundation\Application\Check\ContentChecks;
use AlexandreBulete\DddPageBundle\Application\Check\PageChecker;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPageBundle\Infrastructure\Sylius\Grid\PageGrid;
use AlexandreBulete\DddPageBundle\Infrastructure\Sylius\State\Processor\CreatePageProcessor;
use AlexandreBulete\DddPageBundle\Infrastructure\Sylius\State\Processor\DeletePageProcessor;
use AlexandreBulete\DddPageBundle\Infrastructure\Sylius\State\Processor\UpdatePageProcessor;
use AlexandreBulete\DddPageBundle\Infrastructure\Sylius\State\Provider\PageItemProvider;
use AlexandreBulete\DddPageBundle\Infrastructure\Symfony\Form\PageType;
use AlexandreBulete\DddPageBundle\Infrastructure\Symfony\Validator\UniquePageSlug;
use AlexandreBulete\DddSyliusBundle\Admin\Check\CheckedResourceInterface;
use AlexandreBulete\DddSyliusBundle\Admin\View\AdminRecordInterface;
use AlexandreBulete\DddSyliusBundle\Admin\View\StatusBadge;
use AlexandreBulete\DddSyliusBundle\Translation\TranslatableResourceInterface;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationBadge;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationVersion;
use Sylius\Resource\Metadata\AsResource;
use Sylius\Resource\Metadata\Create;
use Sylius\Resource\Metadata\Delete;
use Sylius\Resource\Metadata\Index;
use Sylius\Resource\Metadata\Update;
use Sylius\Resource\Model\ResourceInterface;
use Symfony\Component\Uid\AbstractUid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;


#[AsResource(
    alias: 'page.page',
    section: 'admin',
    formType: PageType::class,
    templatesDir: '@SyliusAdminUi/crud',
    routePrefix: '/admin',
    driver: false,
    operations: [
        new Create(processor: CreatePageProcessor::class),
        new Update(provider: PageItemProvider::class, processor: UpdatePageProcessor::class),
        new Delete(provider: PageItemProvider::class, processor: DeletePageProcessor::class),
        new Index(grid: PageGrid::class),
    ],
)]
#[UniquePageSlug]
final class PageResource implements ResourceInterface, AdminRecordInterface, TranslatableResourceInterface, CheckedResourceInterface
{
    /** The content's checks, for the list (filled by the grid provider). */
    public ?ContentChecks $checks = null;

    public function __construct(
        public ?AbstractUid $id = null,
        #[Assert\NotBlank]
        #[Assert\Length(max: Page::TITLE_MAX_LENGTH)]
        public ?string $title = null,
        #[Assert\Regex('/^' . Slug::PATTERN . '$/', message: 'page.slug.format')]
        #[Assert\Length(max: Slug::MAX_LENGTH)]
        public ?string $slug = null,
        public ?string $body = null,
        public bool $published = false,
        public ?\DateTimeImmutable $updatedAt = null,
        public ?string $placement = null,
        /** The placement's label, for the list. */
        public ?string $placementLabel = null,
        public ?string $publicUrl = null,
        public ?string $locale = null,
        public bool $translation = false,
        /**
         * Every version of the page, this one included, on a site in several
         * languages: for the translations card.
         *
         * @var list<TranslationVersion>
         */
        public array $versions = [],
        /**
         * The site's languages the page has no version in yet.
         *
         * @var list<string>
         */
        public array $missingLocales = [],
        /**
         * The page in the site's other languages, for the list.
         *
         * @var list<TranslationBadge>
         */
        public array $translations = [],
    ) {}

    public function getId(): ?AbstractUid
    {
        return $this->id;
    }

    public function checkKind(): string
    {
        return PageChecker::KIND;
    }

    public function checkId(): ?string
    {
        return $this->id === null ? null : (string) $this->id;
    }

    public function translationSubjectId(): ?string
    {
        return $this->id === null ? null : (string) $this->id;
    }

    public function translationVersions(): array
    {
        return $this->versions;
    }

    public function missingLocales(): array
    {
        return $this->missingLocales;
    }

    /**
     * The domain refuses it too; here it is an error under the field, before
     * anything is written.
     */
    #[Assert\Callback]
    public function validateOnline(ExecutionContextInterface $context): void
    {
        if ($this->published && trim($this->body ?? '') === '') {
            $context->buildViolation('page.page.empty_online')->atPath('body')->addViolation();
        }
    }

    public function adminLabel(): ?string
    {
        return $this->title;
    }

    public function adminStatus(): ?StatusBadge
    {
        return $this->id === null ? null : ($this->published ? StatusBadge::success('page.page.status_online') : StatusBadge::neutral('page.page.status_offline'));
    }

    public function adminPublicUrl(): ?string
    {
        return $this->publicUrl;
    }

    public static function fromModel(Page $page, ?string $placementLabel = null): self
    {
        return new self(
            id: $page->id->value(),
            title: $page->title,
            slug: $page->slug->value(),
            body: $page->body,
            published: $page->published,
            updatedAt: $page->updatedAt,
            placement: $page->placement?->value(),
            placementLabel: $placementLabel,
            locale: $page->locale->value(),
            translation: $page->isTranslation(),
        );
    }
}
