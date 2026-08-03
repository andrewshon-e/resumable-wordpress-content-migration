<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Domain;

use LogicException;

final readonly class SourceItem
{
    /**
     * @param array<string, mixed>|null $payload
     */
    private function __construct(
        public int $line,
        private ?array $payload,
        private ?string $error,
    ) {
        if ($line < 1) {
            throw new LogicException('Source line numbers must be positive.');
        }

        if (($payload === null) === ($error === null)) {
            throw new LogicException('A source item must contain either a payload or an error.');
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function valid(int $line, array $payload): self
    {
        return new self($line, $payload, null);
    }

    public static function invalid(int $line, string $error): self
    {
        return new self($line, null, $error);
    }

    public function isValid(): bool
    {
        return $this->payload !== null;
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        if ($this->payload === null) {
            throw new LogicException('Invalid source items do not contain a payload.');
        }

        return $this->payload;
    }

    public function error(): string
    {
        if ($this->error === null) {
            throw new LogicException('Valid source items do not contain an error.');
        }

        return $this->error;
    }
}
