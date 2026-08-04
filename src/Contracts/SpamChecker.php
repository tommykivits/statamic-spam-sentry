<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Contracts;

use Tommykivits\SpamSentry\Exceptions\SpamFoundException;

interface SpamChecker
{
    /**
     * @throws SpamFoundException
     */
    public function check(string $value): void;
}
