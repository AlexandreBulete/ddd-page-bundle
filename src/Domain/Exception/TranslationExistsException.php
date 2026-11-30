<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Domain\Exception;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;

/**
 * One version of a page per language.
 */
final class TranslationExistsException extends \DomainException
{
    public function __construct(
        public readonly LocaleVO $locale,
        public readonly string $title,
    ) {
        parent::__construct(sprintf('The page already has a version in "%s": "%s".', $locale->value(), $title));
    }
}
