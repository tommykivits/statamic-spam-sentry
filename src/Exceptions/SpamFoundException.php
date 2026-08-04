<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Exceptions;

use RuntimeException;
use Throwable;

class SpamFoundException extends RuntimeException
{
    public function __construct(
        private readonly string $type = 'word',
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function getType(): string
    {
        return $this->type;
    }
}
