<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class AppendixUnreadableException extends RuntimeException
{
    public static function forFile(string $fileName, ?Throwable $previous = null): self
    {
        return new self(
            "The appendix \"{$fileName}\" could not be read. It may be password-protected or damaged.",
            previous: $previous,
        );
    }
}
