<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Domain\Exception;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;

final class SameLanguageException extends \DomainException
{
    public function __construct(
        public readonly LocaleVO $locale,
    ) {
        parent::__construct(sprintf('The page is already in "%s".', $locale->value()));
    }
}
