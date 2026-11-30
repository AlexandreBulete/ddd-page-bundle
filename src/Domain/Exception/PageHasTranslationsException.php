<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Domain\Exception;

/**
 * An original goes last: its translations would point to nothing.
 */
final class PageHasTranslationsException extends \DomainException
{
    public readonly string $languages;

    /**
     * @param list<string> $locales
     */
    public function __construct(
        public readonly array $locales,
    ) {
        $this->languages = implode(', ', $locales);
        parent::__construct(sprintf('Delete the translations of this page first (%s).', $this->languages));
    }
}
