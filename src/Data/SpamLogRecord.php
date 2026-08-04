<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Data;

use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeInterface;

final readonly class SpamLogRecord
{
    public function __construct(
        public string $type,
        public string $message,
        public ?string $ip,
        public ?string $path,
        public DateTimeImmutable $occurredAt,
    ) {
    }

    /**
     * @return array{type: string, message: string, ip: string|null, path: string|null, occurred_at: string}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'message' => $this->message,
            'ip' => $this->ip,
            'path' => $this->path,
            'occurred_at' => $this->occurredAt->format('Y-m-d H:i'),
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @throws DateMalformedStringException
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type: (string) ($data['type'] ?? 'word'),
            message: (string) ($data['message'] ?? ''),
            ip: $data['ip'] ?? null,
            path: $data['path'] ?? null,
            occurredAt: $data['occurred_at']
                ? new DateTimeImmutable((string) $data['occurred_at'])
                : new DateTimeImmutable(),
        );
    }
}
