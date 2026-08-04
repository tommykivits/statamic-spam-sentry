<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Contracts;

interface SettingsRepository
{
    public function get(string $key, mixed $default = null): mixed;
}
