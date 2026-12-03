<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Infrastructure\Symfony\Controller;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPageBundle\Application\Command\TranslatePage\TranslatePageCommand;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Starts the version of a page in another language, from the edit screen,
 * then opens it: a copy to rewrite, offline. A refusal (the version exists,
 * the address is taken) comes back to the page as a message.
 */
final readonly class TranslatePageAction
{
    public const string ROUTE = 'page_admin_page_translate';
    public const string CSRF_ID = 'page_translate';

    public function __construct(
        private CommandBusInterface $commandBus,
        private CsrfTokenManagerInterface $csrf,
        private UrlGeneratorInterface $urls,
        private TranslatorInterface $translator,
    ) {}

    #[Route(path: '/admin/pages/{id}/translate/{locale}', name: self::ROUTE, methods: ['POST'])]
    public function __invoke(Request $request, string $id, string $locale): RedirectResponse
    {
        if (!$this->csrf->isTokenValid(new CsrfToken(self::CSRF_ID, $request->request->getString('_translate_token')))) {
            throw new AccessDeniedHttpException('Invalid CSRF token.');
        }

        try {
            /** @var Page $translation */
            $translation = $this->commandBus->dispatch(new TranslatePageCommand(PageId::fromString($id), LocaleVO::fromString($locale)));
        } catch (\DomainException $refusal) {
            $this->flash($request, 'error', $this->refusal($refusal));

            return new RedirectResponse($this->urls->generate('page_admin_page_update', ['id' => $id]), Response::HTTP_SEE_OTHER);
        }

        $this->flash($request, 'success', $this->translator->trans('page.translated', ['%locale%' => strtoupper($locale)], 'flashes'));

        return new RedirectResponse($this->urls->generate('page_admin_page_update', ['id' => (string) $translation->id]), Response::HTTP_SEE_OTHER);
    }

    private function flash(Request $request, string $type, string $message): void
    {
        $session = $request->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add($type, $message);
        }
    }

    /**
     * The same message as for a refusal on a back-office form.
     */
    private function refusal(\DomainException $refusal): string
    {
        $short = (new \ReflectionClass($refusal))->getShortName();
        $parameters = [];
        foreach (get_object_vars($refusal) as $name => $value) {
            if (is_scalar($value) || $value instanceof \Stringable) {
                $parameters["%{$name}%"] = (string) $value;
            }
        }

        return $this->translator->trans('domain_refusal.' . strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $short)), $parameters, 'flashes');
    }
}
