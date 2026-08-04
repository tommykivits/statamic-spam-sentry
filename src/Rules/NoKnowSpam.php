<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Tommykivits\SpamSentry\Exceptions\SpamFoundException;
use Tommykivits\SpamSentry\SpamSentry;
use Tommykivits\SpamSentry\Support\SpamLogger;

use function is_string;

readonly class NoKnowSpam implements ValidationRule
{
    /**
     * @param string $attribute
     * @param string $value
     * @param Closure $fail
     * @return void
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            if (is_string($value) === true) {
                app(SpamSentry::class)->checkText($value);
            }
        } catch (SpamFoundException $exception) {
            app(SpamLogger::class)->log($exception);

            $fail(__('spam-sentry::validation.spam_detected', ['attribute' => $attribute]));
        }
    }
}
