<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Infrastructure\Symfony\Controller;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPageBundle\Application\Command\TranslatePage\TranslatePageCommand;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationStarter;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Starts the version of a page in another language, from the edit screen,
 * then opens it: a copy to rewrite, offline.
 */
final readonly class TranslatePageAction
{
    public const string ROUTE = 'page_admin_page_translate';
    public const string CSRF_ID = 'page_translate';

    public function __construct(
        private CommandBusInterface $commandBus,
        private TranslationStarter $starter,
    ) {}

    #[Route(path: '/admin/pages/{id}/translate/{locale}', name: self::ROUTE, methods: ['POST'])]
    public function __invoke(Request $request, string $id, string $locale): RedirectResponse
    {
        return $this->starter->start($request, self::CSRF_ID, 'page_admin_page_update', $id, $locale, function () use ($id, $locale): string {
            /** @var Page $translation */
            $translation = $this->commandBus->dispatch(new TranslatePageCommand(PageId::fromString($id), LocaleVO::fromString($locale)));

            return (string) $translation->id;
        });
    }
}
