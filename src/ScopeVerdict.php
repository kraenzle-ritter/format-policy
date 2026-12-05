<?php

declare(strict_types=1);

namespace KraenzleRitter\FormatPolicy;

/**
 * What a tenant's `FormatScope` says about one file: accepted, let in with a
 * warning, or refused, with the reason for the latter two.
 */
final readonly class ScopeVerdict
{
    private const ACCEPTED = 'accepted';

    private const WARNING = 'warning';

    private const REFUSED = 'refused';

    private function __construct(
        private string $state,
        private ?string $reason,
    ) {}

    public static function accepted(): self
    {
        return new self(self::ACCEPTED, null);
    }

    public static function warning(string $reason): self
    {
        return new self(self::WARNING, $reason);
    }

    public static function refused(string $reason): self
    {
        return new self(self::REFUSED, $reason);
    }

    public function isAccepted(): bool
    {
        return $this->state === self::ACCEPTED;
    }

    public function isWarning(): bool
    {
        return $this->state === self::WARNING;
    }

    public function isRefused(): bool
    {
        return $this->state === self::REFUSED;
    }

    /**
     * Why the format is outside the scope, in English; null when accepted.
     */
    public function reason(): ?string
    {
        return $this->reason;
    }
}
