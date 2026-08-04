<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry;

use Tommykivits\SpamSentry\Services\IpChecker;
use Tommykivits\SpamSentry\Services\TextSpamChecker;

final readonly class SpamSentry
{
    public function __construct(
        private TextSpamChecker $textSpamChecker,
        private IpChecker $ipReputationChecker,
    ) {
    }

    public function checkText(string $pattern): void
    {
        $this->textSpamChecker->check($pattern);
    }

    public function checkIp(string $pattern): void
    {
        $this->ipReputationChecker->check($pattern);
    }
}
