<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Listeners;

use Statamic\Events\FormSubmitted;
use Tommykivits\SpamSentry\Exceptions\SpamFoundException;
use Tommykivits\SpamSentry\SpamSentry;
use Tommykivits\SpamSentry\Support\SpamLogger;

use function request;

final readonly class CheckSubmissionForBannedIp
{
    public function __construct(
        private SpamSentry $spamSentry,
        private SpamLogger $logger,
    ) {
    }

    /**
     * @param FormSubmitted $event
     * @return void
     */
    public function handle(FormSubmitted $event)
    {
        try {
            $this->spamSentry->checkIp(request()->ip());
        } catch (SpamFoundException $exception) {
            $this->logger->log($exception);

            return false;
        }
    }
}
