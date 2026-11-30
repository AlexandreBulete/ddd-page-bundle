<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Infrastructure\Symfony;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Where the public sees a page, when the application says so
 * (`page.public_route`): the back office links to it and shows the address
 * before the slug field. On a site in several languages, the address is the
 * one of the page's language (`/en/…`).
 */
final readonly class PublicPage
{
    private const string PLACEHOLDER = 'slug-placeholder';

    public function __construct(
        private UrlGeneratorInterface $urls,
        private LocalesInterface $locales,
        private ?string $route = null,
    ) {}

    public function url(string $slug, ?string $locale = null): ?string
    {
        if ($this->route === null) {
            return null;
        }
        $parameters = ['slug' => $slug];
        // One language: no `_locale`, which would end up in the query string.
        if ($locale !== null && $this->locales->isMultilingual()) {
            $parameters['_locale'] = $locale;
        }

        return $this->urls->generate($this->route, $parameters);
    }

    /**
     * The address up to the slug: `/`.
     */
    public function prefix(?string $locale = null): ?string
    {
        $url = $this->url(self::PLACEHOLDER, $locale);
        if ($url === null || !str_ends_with($url, self::PLACEHOLDER)) {
            return null;
        }

        return substr($url, 0, -\strlen(self::PLACEHOLDER));
    }
}
